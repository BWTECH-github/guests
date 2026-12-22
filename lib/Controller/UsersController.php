<?php

declare(strict_types=1);

/**
 * @author Ilja Neumann <ineumann@owncloud.com>
 * @author Thomas Heinisch <t.heinisch@bw-tech.de>
 * @author Viktar Dubiniuk <dubiniuk@owncloud.com>
 *
 * @copyright Copyright (c) 2017, ownCloud GmbH
 * Modified by BW-Tech GmbH
 * @license GPL-2.0
 *
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; either version 2
 * of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */

namespace OCA\Guests\Controller;

use OC\AppFramework\Http;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Mail\IMailer;
use OCP\Security\ISecureRandom;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\GenericEvent;

class UsersController extends Controller {
	private IUserManager $userManager;

	private IL10N $l10n;

	private IConfig $config;

	private IMailer $mailer;

	private ISecureRandom $secureRandom;

	private EventDispatcherInterface $eventDispatcher;

	private IUserSession $currentUser;

	/**
	 * UsersController constructor.
	 *
	 * @param string $appName
	 * @param IRequest $request
	 * @param IUserManager $userManager
	 * @param IL10N $l10n
	 * @param IConfig $config
	 * @param IMailer $mailer
	 * @param ISecureRandom $secureRandom
	 * @param EventDispatcherInterface $eventDispatcher
	 * @param IUserSession $currentUser
	 */
	public function __construct(
		string $appName,
		IRequest $request,
		IUserManager $userManager,
		IL10N $l10n,
		IConfig $config,
		IMailer $mailer,
		ISecureRandom $secureRandom,
		EventDispatcherInterface $eventDispatcher,
		IUserSession $currentUser
	) {
		parent::__construct($appName, $request);

		$this->userManager = $userManager;
		$this->l10n = $l10n;
		$this->config = $config;
		$this->mailer = $mailer;
		$this->secureRandom = $secureRandom;
		$this->eventDispatcher = $eventDispatcher;
		$this->currentUser = $currentUser;
	}

	// Beide Parameter der Methode unten tragen einen Vorgabewert. Fehlt einer in
	// der Anfrage, übergibt der Dispatcher sonst null - und die strikte
	// Signatur wirft einen TypeError, bevor der Rumpf überhaupt läuft. Beim
	// Aufrufer kam dann ein HTTP 500 an. Gemessen: PUT /apps/guests/users ohne
	// displayName lieferte 500 ("Argument #2 ($displayName) must be of type
	// string, null given"). Leere Werte sind im Rumpf bereits vorgesehen: eine
	// leere Adresse beantwortet die Prüfung mit 422, ein leerer Anzeigename
	// wird übergangen.
	// Die Methode legt Konten an und unterliegt deshalb der CSRF-Prüfung des
	// Kerns; die frühere Ausnahme NoCSRFRequired ist entfallen. Der
	// Freigabedialog (guestshare.js) schickt das Anfrage-Token ohnehin mit,
	// weil oc-requesttoken.js des Kerns es an jede gleichursprüngliche
	// jQuery-Anfrage hängt. Anfragen mit Authorization-Kopf (Basic, Bearer,
	// App-Passwort) nimmt die SecurityMiddleware des Kerns selbst von der
	// Prüfung aus; Skripte und Clients sind also nicht betroffen.
	// Dieser Text steht bewusst VOR dem DocComment: das AppFramework liest die
	// Annotation NoAdminRequired per Reflection aus dem DocComment der
	// Methode, und dazwischen gehört nichts.
	/**
	 *
	 * @NoAdminRequired
	 *
	 * @param string $email
	 * @param string $displayName
	 *
	 * @return DataResponse
	 * @throws \OCP\PreConditionNotMetException
	 */
	public function create(string $email = '', string $displayName = ''): DataResponse {
		$errorMessages = [];
		$email = \trim(\rawurldecode($email));
		$username = \strtolower($email);

		// Ohne brauchbare Adresse haben die folgenden Pruefungen keinen Sinn -
		// und getByEmail() wirft bei einer leeren Zeichenkette eine
		// InvalidArgumentException. Sie lief bisher trotzdem an, weil die
		// Fehlermeldungen erst danach ausgewertet wurden; beim Aufrufer kam
		// deshalb ein HTTP 500 an statt der Meldung, die daneben schon
		// bereitlag.
		if (empty($email) || !$this->mailer->validateMailAddress($email)) {
			return new DataResponse(
				[
					'errorMessages' => [
						'email' => (string)$this->l10n->t('Invalid mail address')
					]
				],
				Http::STATUS_UNPROCESSABLE_ENTITY
			);
		}
		if ($this->isDomainBlocked($email)) {
			$errorMessages['email'] = (string)$this->l10n->t(
				'Domain is blocked.'
			);
		}

		$exists = false;
		if ($this->userManager->userExists($username)) {
			$errorMessages['email'] = (string)$this->l10n->t(
				'A username with that email already exists.'
			);
			$exists = true;
		}

		$users = $this->userManager->getByEmail($email);
		if (!empty($users)) {
			$errorMessages['email'] = (string)$this->l10n->t(
				'A username with that email already exists.'
			);
			$exists = true;
		}

		if (!empty($errorMessages)) {
			$data = ['errorMessages' => $errorMessages];
			// Sprachunabhaengiges Kennzeichen: Der Freigabedialog teilt mit einem
			// vorhandenen Konto einfach weiter. Am Meldungstext kann er das nicht
			// erkennen - der kommt in der Sprache des Benutzers.
			if ($exists) {
				$data['errorCode'] = 'user_exists';
			}
			return new DataResponse($data, Http::STATUS_UNPROCESSABLE_ENTITY);
		}

		$currentUserObj = $this->currentUser->getUser();
		if ($currentUserObj === null) {
			return new DataResponse(
				[
					'message' => (string)$this->l10n->t(
						'No user logged in.'
					)
				],
				Http::STATUS_FORBIDDEN
			);
		}

		$uid = $currentUserObj->getUID();
		$isGuest = (bool) $this->config->getUserValue(
			$uid,
			'owncloud',
			'isGuest',
			''
		);

		if ($isGuest) {
			return new DataResponse(
				[
					'message' => (string)$this->l10n->t(
						'A guest user can not create other guest users.'
					)
				],
				Http::STATUS_FORBIDDEN
			);
		}

		$event = new GenericEvent();

		$this->eventDispatcher->dispatch($event, 'OCP\User::createPassword');

		if ($event->hasArgument('password')) {
			$password = $event->getArgument('password');
		} else {
			$password = $this->secureRandom->generate(20);
		}

		$user = $this->userManager->createUser(
			$username,
			$password
		);

		$user->setEMailAddress($email);

		if (!empty($displayName)) {
			$user->setDisplayName($displayName);
		}

		$token = $this->secureRandom->generate(
			21,
			ISecureRandom::CHAR_DIGITS .
			ISecureRandom::CHAR_LOWER .
			ISecureRandom::CHAR_UPPER
		);

		$this->config->setUserValue(
			$username,
			'guests',
			'registerToken',
			$token
		);

		$this->config->setUserValue(
			$username,
			'guests',
			'created',
			\strval(\time())
		);

		$this->config->setUserValue(
			$username,
			'owncloud',
			'isGuest',
			'1'
		);

		return new DataResponse(
			[
				'userid' => $user->getUID(),
				'displayname' => $user->getDisplayName(),
				'email' => $user->getEMailAddress(),
				'message' => (string)$this->l10n->t(
					'User successfully created'
				)
			],
			Http::STATUS_CREATED
		);
	}

	public function isDomainBlocked(string $email): bool {
		// disable to add users from blocked domains
		$blockedDomainsValue = \OC::$server->getConfig()->getAppValue('guests', 'blockdomains', '');
		$blockedDomains = \explode(',', $blockedDomainsValue);
		$emailDomain = \explode('@', $email);
		if (\count($emailDomain) !== 2) {
			return false;
		}
		foreach ($blockedDomains as $blockedDomain) {
			$blockedDomain = \trim($blockedDomain);
			if ($blockedDomain !== '' && \strtolower($emailDomain[1]) === \strtolower($blockedDomain)) {
				return true;
			}
		}
		return false;
	}
}
