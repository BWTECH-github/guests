#!/usr/bin/env python3
"""E2E für den Backport 0.13.1.1 auf Server 10.16 mit PHP 7.4.

Ablauf wie bei einer Instanz mit SSO-Einstieg: Der Einladende arbeitet unter
dem zweiten Einstieg /oc-shib, legt einen Gast an und gibt ihm eine Datei frei. Geprüft werden die
Links in der Einladungsmail und danach – ohne SSO – Passwortvergabe, Anmeldung
des Gastes und dass er die Freigabe sieht.

Variante „upstream“ (unverändertes 0.13.1) ist die Gegenprobe: Dort MUSS der
Link /oc-shib enthalten, sonst bildet der Test den Fehler gar nicht nach.

Aufruf: e2e.py --basis URL --variante upstream|backport --mails ORDNER --log DATEI
Kennwort des Admins in ADMIN_PASS.
"""
import argparse
import base64
import email
import email.policy
import html
import http.cookiejar
import json
import os
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

GAST = 'gast-e2e@example.org'
GAST_PW = 'Gast-E2E-2026!x9'
DATEI = 'e2e-freigabe.txt'
SSO = '/oc-shib'


class KeineWeiterleitung(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class Sitzung:
    def __init__(self, basis: str):
        self.basis = basis.rstrip('/')
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), KeineWeiterleitung())

    def abruf(self, pfad, methode='GET', daten=None, kopf=None):
        url = pfad if pfad.startswith('http') else self.basis + pfad
        anfrage = urllib.request.Request(url, data=daten, method=methode, headers=kopf or {})
        try:
            with self.opener.open(anfrage, timeout=60) as r:
                return r.status, r.read(), dict(r.headers)
        except urllib.error.HTTPError as f:
            return f.code, f.read(), dict(f.headers or {})


def basic(user: str, kennwort: str) -> dict:
    return {'Authorization': 'Basic ' + base64.b64encode(f'{user}:{kennwort}'.encode()).decode()}


def formular(werte: dict) -> bytes:
    return urllib.parse.urlencode(werte).encode()


FORM = {'Content-Type': 'application/x-www-form-urlencoded'}


def formularfelder(seite: bytes) -> dict:
    """Alle vorbelegten Felder des Formulars wie ein Browser (E-Mail ist ein Textfeld, Token versteckt)."""
    felder = {}
    for tag in re.findall(rb'<input[^>]*>', seite or b''):
        name = re.search(rb'name="([^"]+)"', tag)
        wert = re.search(rb'value="([^"]*)"', tag)
        if name and b'type="password"' not in tag:
            felder[name.group(1).decode()] = html.unescape(wert.group(1).decode()) if wert else ''
    return felder


def mail_holen(ordner: Path) -> email.message.EmailMessage:
    for _ in range(40):
        for datei in sorted(ordner.glob('*.eml')):
            nachricht = email.message_from_bytes(datei.read_bytes(), policy=email.policy.default)
            if GAST in str(nachricht.get('To', '')):
                return nachricht
        time.sleep(0.5)
    sys.exit('Keine Einladungsmail an den Gast angekommen.')


def main() -> None:
    p = argparse.ArgumentParser()
    p.add_argument('--basis', required=True)
    p.add_argument('--variante', choices=['upstream', 'backport'], required=True)
    p.add_argument('--mails', required=True)
    p.add_argument('--log', required=True)
    a = p.parse_args()
    basis = a.basis.rstrip('/')
    admin = basic('admin', os.environ['ADMIN_PASS'])
    fehler = []
    s = Sitzung(basis)

    def pruefe(bedingung: bool, text: str) -> None:
        print(('OK    ' if bedingung else 'FEHLER') + ' ' + text)
        if not bedingung:
            fehler.append(text)

    # 1. Datei für die Freigabe (WebDAV, normaler Einstieg)
    code = s.abruf(f'/remote.php/webdav/{DATEI}', 'PUT', b'Freigabe fuer den Gast\n', admin)[0]
    pruefe(code in (201, 204), f'Datei hochgeladen ({code})')

    # 2. Gast anlegen und 3. freigeben – beides unter /oc-shib, wie über den SSO-Einstieg
    code, antwort, _ = s.abruf(SSO + '/index.php/apps/guests/users', 'PUT',
                               formular({'email': GAST, 'displayName': 'Gast E2E'}), {**admin, **FORM})
    pruefe(code in (200, 201), f'Gast über {SSO} angelegt ({code}) {antwort[:120]!r}')
    code, antwort, _ = s.abruf(SSO + '/ocs/v1.php/apps/files_sharing/api/v1/shares?format=json', 'POST',
                               formular({'path': f'/{DATEI}', 'shareType': 0, 'shareWith': GAST, 'permissions': 1}),
                               {**admin, **FORM, 'OCS-APIRequest': 'true'})
    status = None
    try:
        status = json.loads(antwort)['ocs']['meta']['statuscode']
    except (ValueError, KeyError, TypeError):
        pass
    pruefe(code == 200 and status == 100, f'Freigabe über {SSO} angelegt (HTTP {code}, OCS {status})')

    # 4. Links in der Einladungsmail
    nachricht = mail_holen(Path(a.mails))
    text = nachricht.get_body(preferencelist=('plain', 'html')).get_content()
    links = re.findall(r'https?://[^\s"<>\']+', text)
    passwort_link = next((l for l in links if '/apps/guests/register/' in l), '')
    datei_link = next((l for l in links if '/index.php/f/' in l), '')
    print(f'Passwort-Link: {passwort_link}\nDatei-Link:    {datei_link}')
    if a.variante == 'upstream':
        pruefe(f'{SSO}/' in passwort_link, 'Gegenprobe: unverändertes 0.13.1 setzt /oc-shib in den Passwort-Link')
    else:
        pruefe(passwort_link.startswith(basis + '/index.php/apps/guests/register/'),
               'Passwort-Link zeigt auf den normalen Einstieg')
        pruefe(datei_link.startswith(basis + '/index.php/f/'), 'Datei-Link zeigt auf den normalen Einstieg')
        pruefe(SSO not in passwort_link + datei_link, 'kein /oc-shib in den Links')

        # 5. Passwortvergabe ohne SSO-Sitzung (neue Sitzung, nichts angemeldet)
        g = Sitzung(basis)
        code, seite, _ = g.abruf(passwort_link)
        pruefe(code == 200, f'Passwortseite ohne Anmeldung erreichbar ({code})')
        felder = formularfelder(seite)
        pruefe(felder.get('email') == GAST and bool(felder.get('token')), 'Formular mit E-Mail und Token vorbelegt')
        felder.update({'password': GAST_PW})
        # Wie der Browser: an die Adresse im Formular senden (action)
        aktion = re.search(rb'<form[^>]*action="([^"]+)"', seite or b'')
        ziel_url = html.unescape(aktion.group(1).decode()) if aktion else '/index.php/apps/guests/register'
        pruefe(SSO not in ziel_url, f'Formular sendet an den normalen Einstieg ({ziel_url})')
        code, _, kopf = g.abruf(ziel_url, 'POST', formular(felder), FORM)
        pruefe(code in (302, 303), f'Passwort gesetzt ({code} → {kopf.get("Location", "")})')

        # 6. Gast meldet sich am normalen Einstieg an
        code, seite, _ = g.abruf('/index.php/login')
        token = re.search(rb'name="requesttoken" value="([^"]+)"', seite or b'')
        code, _, kopf = g.abruf('/index.php/login', 'POST', formular({
            'user': GAST, 'password': GAST_PW, 'requesttoken': token.group(1).decode() if token else ''}), FORM)
        ziel = kopf.get('Location', '')
        pruefe(code == 303 and '/login' not in ziel, f'Anmeldung des Gastes ({code} → {ziel})')

        # 7. Gast sieht die Freigabe
        code, antwort, _ = g.abruf('/remote.php/dav/files/' + urllib.parse.quote(GAST) + '/', 'PROPFIND', None,
                                   {**basic(GAST, GAST_PW), 'Depth': '1'})
        pruefe(code == 207 and DATEI.encode() in antwort, f'Gast sieht die Freigabe ({code})')

    # 8. Keine PHP-Meldung aus der Gäste-App im owncloud.log
    log = Path(a.log)
    meldungen = []
    if log.is_file():
        for zeile in log.read_text(encoding='utf-8', errors='replace').splitlines():
            try:
                eintrag = json.loads(zeile)
            except ValueError:
                continue
            if eintrag.get('app') == 'PHP' and '/apps/guests/' in str(eintrag.get('message', '')):
                meldungen.append(str(eintrag.get('message'))[:300])
    for m in meldungen[:10]:
        print('  ' + m)
    pruefe(not meldungen, f'keine PHP-Meldungen der Gäste-App im Log ({len(meldungen)})')

    if fehler:
        sys.exit(f'{len(fehler)} Prüfung(en) fehlgeschlagen.')
    print('Alle Prüfungen bestanden.')


if __name__ == '__main__':
    main()
