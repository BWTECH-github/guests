/*
 * Modified by BW-Tech GmbH
 * @license GPL-2.0
 */

describe('Guest share tests', function() {
	it('shows the concrete share API error', function() {
		spyOn(OC.dialogs, 'alert');

		OCA.Guests.GuestShare.showShareError(
			'Mail transport is unavailable',
			'guest@example.org'
		);

		expect(OC.dialogs.alert).toHaveBeenCalledWith(
			t(
				'guests',
				'Guest {email} could not be invited: {error}',
				{
					email: 'guest@example.org',
					error: 'Mail transport is unavailable'
				}
			),
			t('guests', 'Guest invitation failed')
		);
	});

	it('falls back to a translated share error', function() {
		spyOn(OC.dialogs, 'alert');

		OCA.Guests.GuestShare.showShareError('', 'guest@example.org');

		expect(OC.dialogs.alert).toHaveBeenCalledWith(
			t(
				'guests',
				'Guest {email} could not be invited: {error}',
				{
					email: 'guest@example.org',
					error: t('guests', 'The server did not provide a reason.')
				}
			),
			t('guests', 'Guest invitation failed')
		);
	});

	describe('account that already exists', function() {
		var model;
		var server;

		beforeEach(function() {
			model = {
				addShare: jasmine.createSpy('addShare'),
				fetch: jasmine.createSpy('fetch')
			};
			server = sinon.fakeServer.create();
			spyOn(OC.dialogs, 'alert');
		});

		afterEach(function() {
			server.restore();
		});

		function refuse(body) {
			expect(server.requests.length).toEqual(1);
			expect(server.requests[0].method).toEqual('PUT');
			server.requests[0].respond(422, {'Content-Type': 'application/json'}, JSON.stringify(body));
		}

		it('shares with the account whatever the language of the message', function() {
			OCA.Guests.GuestShare.addGuest(model, 'Gast@Example.org');
			refuse({
				errorCode: 'user_exists',
				errorMessages: {email: 'Ya existe un usuario con esta dirección de email.'}
			});

			expect(model.addShare).toHaveBeenCalled();
			expect(model.addShare.calls.mostRecent().args[0].shareWith).toEqual('gast@example.org');
			expect(model.addShare.calls.mostRecent().args[0].shareType).toEqual(0);
			expect(OC.dialogs.alert).not.toHaveBeenCalled();
		});

		it('still recognises the wording of servers without the code', function() {
			OCA.Guests.GuestShare.addGuest(model, 'gast@example.org');
			refuse({errorMessages: {email: 'A username with that email already exists.'}});

			expect(model.addShare).toHaveBeenCalled();
			expect(OC.dialogs.alert).not.toHaveBeenCalled();
		});

		it('reports any other refusal and does not share', function() {
			var failed = jasmine.createSpy('failed');
			OCA.Guests.GuestShare.addGuest(model, 'gast@gesperrt.example', {error: failed});
			refuse({errorMessages: {email: 'El dominio está bloqueado.'}});

			expect(model.addShare).not.toHaveBeenCalled();
			expect(OC.dialogs.alert).toHaveBeenCalled();
			expect(failed).toHaveBeenCalledWith('El dominio está bloqueado.');
		});
	});
});
