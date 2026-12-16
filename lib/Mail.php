<?php

declare(strict_types=1);

/**
 * @author Ilja Neumann <ineumann@owncloud.com>
 * @author Jörn Friedrich Dreyer <jfd@butonic.de>
 * @author Thomas Heinisch <t.heinisch@bw-tech.de>
 * @author Vincent Petry <pvince81@owncloud.com>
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

namespace OCA\Guests;

use OCP\Defaults;
use OCP\IL10N;
use OCP\IConfig;
use OCP\ILogger;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Mail\IMailer;
use OCP\Share;
use OCP\Template;
use OCP\Util;

class Mail {
	private ILogger $logger;

	private IUserSession $userSession;

	private IMailer $mailer;

	private Defaults $defaults;

	private IL10N $l10n;

	private ?IConfig $config;

	private IURLGenerator $urlGenerator;

	private IUserManager $userManager;

	public function __construct(
		ILogger $logger,
		IUserSession $userSession,
		IMailer $mailer,
		Defaults $defaults,
		IL10N $l10n,
		?IConfig $config,
		IUserManager $userManager,
		IURLGenerator $urlGenerator
	) {
		$this->logger = $logger;
		$this->userSession = $userSession;
		$this->mailer = $mailer;
		$this->defaults = $defaults;
		$this->l10n = $l10n;
		$this->config = $config;
		$this->userManager = $userManager;
		$this->urlGenerator = $urlGenerator;
	}

	/**
	 * Sends out a reset password mail if the user is a guest and does not have
	 * a password set, yet.
	 *
	 * @param Share\IShare $share
	 * @param string $uid
	 * @param string $token
	 *
	 * @throws \Exception
	 */
	public function sendGuestInviteMail(Share\IShare $share, string $uid, string $token): void {
		$shareWith = $share->getSharedWith();
		$shareWithUser = $this->userManager->get($shareWith);
		if ($shareWithUser === null) {
			throw new \Exception("User '$shareWith' not found");
		}
		$shareWithEmail = $shareWithUser->getEMailAddress();

		$uidUser = $this->userManager->get($uid);
		$replyTo = $uidUser?->getEMailAddress();

		$currentUser = $this->userSession->getUser();
		if ($currentUser === null) {
			throw new \Exception('No user in session');
		}
		$senderDisplayName = $currentUser->getDisplayName();

		$registerLink = $this->guestLink(
			'guests.register.showPasswordForm',
			['email' => $shareWithEmail, 'token' => $token]
		);

		$this->logger->debug("sending invite to $shareWith: $registerLink", ['app' => 'guests']);

		$filename = \trim($share->getTarget(), '/');
		$defaultLanguage = $this->getDefaultLanguage();
		$l10n = $defaultLanguage ?? $this->l10n;
		$subject = (string)$l10n->t('%s shared »%s« with you', [$senderDisplayName, $filename]);
		$expiration = $share->getExpirationDate();
		$expirationTimestamp = null;
		if ($expiration instanceof \DateTime) {
			try {
				$expirationTimestamp = $expiration->getTimestamp();
			} catch (\Exception $e) {
				$this->logger->error("Couldn't read date: " . $e->getMessage(), ['app' => 'sharing']);
			}
		}

		$link = $this->guestLink(
			'files.viewcontroller.showFile',
			['fileId' => $share->getNode()->getId()]
		);

		[$htmlBody, $textBody] = $this->createMailBody(
			$filename,
			$link,
			$registerLink,
			$this->defaults->getName(),
			$senderDisplayName,
			$expirationTimestamp,
			$shareWithEmail ?? '',
			$defaultLanguage
		);

		try {
			$message = $this->mailer->createMessage();
			$message->setTo([$shareWithEmail => $shareWith]);
			$message->setSubject($subject);
			$message->setHtmlBody($htmlBody);
			$message->setPlainBody($textBody);
			$message->setFrom([
				Util::getDefaultEmailAddress('sharing-noreply') =>
					(string)$this->l10n->t('%s via %s', [
						$senderDisplayName,
						$this->defaults->getName()
					]),
			]);

			if ($replyTo !== null) {
				$message->setReplyTo([$replyTo]);
			}

			$this->mailer->send($message);
		} catch (\Exception $e) {
			$this->logger->error("Failed to send reset email: " . $e->getMessage(), ['app' => 'guests']);
			throw new \Exception((string)$this->l10n->t(
				'Couldn\'t send reset email. Please contact your administrator.'
			));
		}
	}

	/**
	 * @throws \Exception
	 */
	public function sendGuestPlainInviteMail(string $shareWith, string $uid, string $token): void {
		$shareWithUser = $this->userManager->get($shareWith);
		if ($shareWithUser === null) {
			throw new \Exception("User '$shareWith' not found");
		}
		$shareWithEmail = $shareWithUser->getEMailAddress();

		$uidUser = $this->userManager->get($uid);
		$replyTo = $uidUser?->getEMailAddress();

		$currentUser = $this->userSession->getUser();
		if ($currentUser === null) {
			throw new \Exception('No user in session');
		}
		$senderDisplayName = $currentUser->getDisplayName();

		$registerLink = $this->guestLink(
			'guests.register.showPasswordForm',
			['email' => $shareWithEmail, 'token' => $token]
		);

		$this->logger->debug("sending invite to $shareWith: $registerLink", ['app' => 'guests']);

		$defaultLanguage = $this->getDefaultLanguage();
		$l10n = $defaultLanguage ?? $this->l10n;
		$subject = (string)$l10n->t('%s invited you', [$senderDisplayName]);

		[$htmlBody, $textBody] = $this->createMailBody(
			null,
			null,
			$registerLink,
			$this->defaults->getName(),
			$senderDisplayName,
			null,
			$shareWithEmail ?? '',
			$defaultLanguage
		);

		try {
			$message = $this->mailer->createMessage();
			$message->setTo([$shareWithEmail => $shareWith]);
			$message->setSubject($subject);
			$message->setHtmlBody($htmlBody);
			$message->setPlainBody($textBody);
			$message->setFrom([
				Util::getDefaultEmailAddress('sharing-noreply') =>
					(string)$this->l10n->t('%s via %s', [
						$senderDisplayName,
						$this->defaults->getName()
					]),
			]);

			if ($replyTo !== null) {
				$message->setReplyTo([$replyTo]);
			}

			$this->mailer->send($message);
		} catch (\Exception $e) {
			$this->logger->error("Failed to send reset email: " . $e->getMessage(), ['app' => 'guests']);
			throw new \Exception((string)$this->l10n->t(
				'Couldn\'t send reset email. Please contact your administrator.'
			));
		}
	}

	/**
	 * create mail body for plain text and html mail
	 *
	 * @param string|null $filename the shared file
	 * @param string|null $link link to the shared file
	 * @param string $passwordLink link to set password
	 * @param string $cloudName name of the cloud instance
	 * @param string $displayName sender display name
	 * @param int|null $expiration expiration date (timestamp)
	 * @param string $guestEmail guest email address
	 * @param IL10N|null $overrideL10n language to be used
	 * @return array{0: string, 1: string} an array of the html mail body and the plain text mail body
	 */
	private function createMailBody(
		?string $filename,
		?string $link,
		string $passwordLink,
		string $cloudName,
		string $displayName,
		?int $expiration,
		string $guestEmail,
		?IL10N $overrideL10n = null
	): array {
		$formattedDate = $expiration !== null ? $this->l10n->l('date', $expiration) : null;
		$l10n = $overrideL10n ?? $this->l10n;

		/*
		 * Anzeigename und Dateiname stehen in der HTML-Fassung in einem Satz,
		 * der selbst Auszeichnung traegt ("%s has shared <strong>%s</strong>
		 * with you") und deshalb mit print_unescaped ausgegeben wird.
		 * IL10N::t() setzt die Werte per vsprintf ein und maskiert nichts: wer
		 * eine Datei mit Markup im Namen teilt oder seinen Anzeigenamen setzt,
		 * bestimmt damit HTML in einer Mail, die der Server unter der Marke der
		 * Instanz verschickt. Maskiert wird deshalb hier, an der Uebergabe an
		 * das HTML-Blatt - der Kern macht es an derselben Stelle so
		 * (OC\Share\MailNotifications::createMailBody).
		 *
		 * Die Textfassung unten bekommt weiter die Rohwerte, sonst staenden
		 * Entitaeten in der reinen Textmail.
		 *
		 * Instanzname, Passwort-Adresse und Login-Adresse bleiben roh: Die
		 * Redesign-Vorlage gibt sie selbst mit p() aus (die Schaltfläche
		 * html.mail.button des Kerns ebenso). Vorab maskiert stünden sie
		 * doppelt maskiert in der Mail. Die main-Vorlage gibt sie unmaskiert
		 * aus und bekommt sie deshalb in main maskiert übergeben.
		 *
		 * Die Freigabe-Adresse dagegen steht in der Redesign-Vorlage in einem
		 * übersetzten Satz mit HTML (print_unescaped) und wird deshalb wie in
		 * main hier maskiert.
		 */
		$html = new Template('guests', 'mail/invite', '', false, $l10n->getLanguageCode());
		$html->assign('link', $link === null ? null : Util::sanitizeHTML($link));
		$html->assign('password_link', $passwordLink);
		$html->assign('cloud_name', $cloudName);
		$html->assign('user_displayname', Util::sanitizeHTML($displayName));
		$html->assign('filename', $filename === null ? null : Util::sanitizeHTML($filename));
		$html->assign('expiration', $formattedDate);
		$html->assign('guestEmail', $guestEmail);
		$htmlMail = $html->fetchPage();

		$plainText = new Template('guests', 'mail/altinvite', '', false, $l10n->getLanguageCode());
		$plainText->assign('link', $link);
		$plainText->assign('password_link', $passwordLink);
		$plainText->assign('cloud_name', $cloudName);
		$plainText->assign('user_displayname', $displayName);
		$plainText->assign('filename', $filename);
		$plainText->assign('expiration', $formattedDate);
		$plainText->assign('guestEmail', $guestEmail);
		$plainTextMail = $plainText->fetchPage();

		return [$htmlMail, $plainTextMail];
	}

	/**
	 * Absolute Adresse für einen Link in einer Gast-Mail, siehe instanceLink().
	 *
	 * @param array<string, mixed> $parameters
	 */
	private function guestLink(string $route, array $parameters): string {
		$link = $this->urlGenerator->linkToRouteAbsolute($route, $parameters);
		$cliUrl = $this->config === null ? '' : (string)$this->config->getSystemValue('overwrite.cli.url', '');
		return self::instanceLink($link, $this->urlGenerator->getAbsoluteURL('/'), $cliUrl);
	}

	/**
	 * Links in Gast-Mails zeigen auf den Webroot der Instanz (overwrite.cli.url), auch wenn der
	 * Einladende unter einem anderen Webroot arbeitet – etwa unter dem SSO-Einstieg „/oc-shib“
	 * einer Shibboleth-Anmeldung. Diesen Einstieg schützt der Webserver mit einer SSO-Sitzung;
	 * Gäste haben kein Konto beim Identitätsanbieter und kämen dort nur bis zu dessen
	 * Anmeldeseite statt zur Passwortvergabe. Schema und Host der Anfrage bleiben; ohne
	 * (gültige) overwrite.cli.url oder bei gleichem Webroot bleibt der Link, wie er ist.
	 *
	 * @param string $link absolute Adresse, wie linkToRouteAbsolute() sie liefert
	 * @param string $requestBase getAbsoluteURL('/'): Schema, Host und Webroot der Anfrage
	 * @param string $cliUrl Wert von overwrite.cli.url
	 */
	public static function instanceLink(string $link, string $requestBase, string $cliUrl): string {
		$cli = \parse_url($cliUrl);
		if ($cliUrl === '' || !\is_array($cli) || empty($cli['host'])) {
			return $link;
		}
		$instanceRoot = \rtrim($cli['path'] ?? '', '/');
		$requestRoot = \rtrim((string)\parse_url($requestBase, PHP_URL_PATH), '/');
		if ($requestRoot === $instanceRoot) {
			return $link;
		}
		$prefix = \rtrim($requestBase, '/');
		if (!\str_starts_with($link, $prefix . '/')) {
			return $link;
		}
		$origin = \substr($prefix, 0, \strlen($prefix) - \strlen($requestRoot));
		return $origin . $instanceRoot . \substr($link, \strlen($prefix));
	}

	/**
	 * get default_language if defined in config.php
	 *
	 * Katalog dieser App, nicht 'lib': Betreff („%s invited you“) und
	 * Mailtext stehen nur hier. Mit 'lib' kam der Betreff der Einladung ohne
	 * Freigabe englisch an, sobald default_language gesetzt war.
	 *
	 * @return IL10N|null
	 */
	private function getDefaultLanguage(): ?IL10N {
		if ($this->config === null) {
			return null;
		}

		$defaultLang = $this->config->getSystemValue('default_language', false);
		if ($defaultLang !== false) {
			return \OC::$server->getL10N('guests', $defaultLang);
		}
		return null;
	}
}
