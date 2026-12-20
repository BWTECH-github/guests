#!/usr/bin/env python3
"""Minimaler SMTP-Empfänger für den E2E-Test: nimmt jede Mail an und legt sie als .eml ab.

Aufruf: smtp_sink.py <port> <zielordner>
Nur Standardbibliothek (smtpd gibt es ab Python 3.12 nicht mehr).
"""
import socketserver
import sys
from pathlib import Path

ZIEL = Path(sys.argv[2])
ZIEL.mkdir(parents=True, exist_ok=True)


class Sitzung(socketserver.StreamRequestHandler):
    def antwort(self, text: str) -> None:
        self.wfile.write((text + '\r\n').encode('ascii'))

    def handle(self) -> None:
        self.antwort('220 e2e ESMTP')
        while True:
            zeile = self.rfile.readline()
            if not zeile:
                return
            befehl = zeile.decode('utf-8', 'replace').strip().upper()
            if befehl.startswith('EHLO'):
                self.wfile.write(b'250-e2e\r\n250 8BITMIME\r\n')
            elif befehl == 'DATA':
                self.antwort('354 go ahead')
                teile = []
                while True:
                    z = self.rfile.readline()
                    if not z or z in (b'.\r\n', b'.\n'):
                        break
                    teile.append(z[1:] if z.startswith(b'..') else z)
                nummer = len(list(ZIEL.glob('*.eml'))) + 1
                (ZIEL / f'{nummer:03}.eml').write_bytes(b''.join(teile))
                self.antwort('250 stored')
            elif befehl == 'QUIT':
                self.antwort('221 bye')
                return
            else:
                # HELO, MAIL FROM, RCPT TO, RSET, NOOP …
                self.antwort('250 OK')


class Server(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True


if __name__ == '__main__':
    Server(('127.0.0.1', int(sys.argv[1])), Sitzung).serve_forever()
