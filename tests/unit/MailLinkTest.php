<?php
/**
 * Modified by BW-Tech GmbH
 *
 * @license GPL-2.0
 */

declare(strict_types=1);

namespace OCA\Guests\Tests\Unit;

use OCA\Guests\Mail;
use PHPUnit\Framework\TestCase;

/**
 * Links in Gast-Mails: Webroot der Instanz statt des SSO-Einstiegs (OP-346).
 */
class MailLinkTest extends TestCase {
	public static function linkProvider(): array {
		$register = '/index.php/apps/guests/register/gast@example.org/TOKEN';
		return [
			'SSO-Einstieg, Instanz an der Wurzel' => [
				'https://cloud.example.org/oc-shib' . $register,
				'https://cloud.example.org/oc-shib/',
				'https://cloud.example.org',
				'https://cloud.example.org' . $register,
			],
			'SSO-Einstieg, overwrite.cli.url mit Schrägstrich' => [
				'https://cloud.example.org/oc-shib' . $register,
				'https://cloud.example.org/oc-shib/',
				'https://cloud.example.org/',
				'https://cloud.example.org' . $register,
			],
			'Instanz unter Unterpfad, SSO-Einstieg daneben' => [
				'https://example.org/cloud-sso' . $register,
				'https://example.org/cloud-sso/',
				'https://example.org/cloud',
				'https://example.org/cloud' . $register,
			],
			'Host der Anfrage bleibt (eigene Domain)' => [
				'https://dateien.kunde.de/oc-shib' . $register,
				'https://dateien.kunde.de/oc-shib/',
				'https://kunde.owncloud.online',
				'https://dateien.kunde.de' . $register,
			],
			'gleicher Webroot: unverändert' => [
				'https://cloud.example.org' . $register,
				'https://cloud.example.org/',
				'https://cloud.example.org',
				'https://cloud.example.org' . $register,
			],
			'gleicher Unterpfad: unverändert' => [
				'https://example.org/cloud' . $register,
				'https://example.org/cloud/',
				'https://other.example.org/cloud/',
				'https://example.org/cloud' . $register,
			],
			'ohne overwrite.cli.url: unverändert' => [
				'https://cloud.example.org/oc-shib' . $register,
				'https://cloud.example.org/oc-shib/',
				'',
				'https://cloud.example.org/oc-shib' . $register,
			],
			'overwrite.cli.url ohne Host: unverändert' => [
				'https://cloud.example.org/oc-shib' . $register,
				'https://cloud.example.org/oc-shib/',
				'/oc',
				'https://cloud.example.org/oc-shib' . $register,
			],
			'Link mit anderem Anfang: unverändert' => [
				'https://anders.example.org/oc-shib' . $register,
				'https://cloud.example.org/oc-shib/',
				'https://cloud.example.org',
				'https://anders.example.org/oc-shib' . $register,
			],
			'Datei-Link' => [
				'https://cloud.example.org/oc-shib/index.php/f/42',
				'https://cloud.example.org/oc-shib/',
				'https://cloud.example.org',
				'https://cloud.example.org/index.php/f/42',
			],
		];
	}

	/**
	 * @dataProvider linkProvider
	 */
	public function testInstanceLink(string $link, string $requestBase, string $cliUrl, string $expected): void {
		$this->assertSame($expected, Mail::instanceLink($link, $requestBase, $cliUrl));
	}
}
