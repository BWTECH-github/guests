/**
 * @author Felix Heidecke <felix@heidecke.me>
 * @author Thomas Heinisch <t.heinisch@bw-tech.de>
 * @author Vincent Petry <pvince81@owncloud.com>
 *
 * @copyright Copyright (c) 2018, ownCloud GmbH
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

(function() {
	if (!OCA.Guests) {
		OCA.Guests = {};
	}

	var GuestShare = {
		model: null,
		email: null,

		showShareError: function(message, email) {
			var reason = message || t('guests', 'The server did not provide a reason.');
			OC.dialogs.alert(
				t(
					'guests',
					'Guest {email} could not be invited: {error}',
					{
						email: email || this.email,
						error: reason
					}
				),
				t('guests', 'Guest invitation failed')
			);
		},

		addGuest: function (model, email, callbacks) {
			this.model = model;
			this.email = email;
			callbacks = callbacks || {};

			var self = this;
			var xhrObject = {
				type: 'PUT',
				url: OC.generateUrl('/apps/guests/users'),
				dataType: 'text',
				data: {
					displayName: this.email,
					username: this.email,
					email: this.email
				}
			};

			var shareWithGuest = function() {
				// User was successfully created - now create the share
				var properties = {
					shareType: 0, // SHARE_TYPE_USER
					shareWith: email.toLowerCase(),
					permissions: OC.PERMISSION_CREATE | OC.PERMISSION_UPDATE
						| OC.PERMISSION_READ | OC.PERMISSION_DELETE
				};
				var options = {
					success: function() {
						if (self.model) {
							self.model.fetch();
						}
						if (callbacks.success) {
							callbacks.success();
						}
					},
					error: function(obj, msg) {
						GuestShare.showShareError(msg, email);
						if (callbacks.error) {
							callbacks.error(msg);
						}
					}
				};

				self.model.addShare(properties, options);
			};

			$.ajax(xhrObject).done(function (xhr) {
				shareWithGuest();
			}).fail(function (xhr) {
				// Check if user already exists (HTTP 422)
				if (xhr.status === 422) {
					var response;
					try {
						response = JSON.parse(xhr.responseText);
					} catch (e) {
						response = {};
					}
					
					// If error is "user already exists", proceed with sharing
					// This allows sharing with existing guest users or regular users
					//
					// Entschieden wird am Kennzeichen des Servers, nicht am
					// Meldungstext: der kommt in der Sprache des Benutzers. Bisher
					// wurde nur der englische und der deutsche Wortlaut erkannt - in
					// jeder anderen Sprache endete das Teilen mit einem vorhandenen
					// Gast in der Meldung "existiert bereits" statt in einer Freigabe.
					// Der Wortlaut bleibt als zweiter Weg für ältere Server.
					var exists = response.errorCode === 'user_exists'
						|| !!(response.errorMessages && response.errorMessages.email
							&& (response.errorMessages.email.indexOf('already exists') !== -1
								|| response.errorMessages.email.indexOf('existiert bereits') !== -1));
					if (exists) {
						shareWithGuest();
					} else {
						// Other validation errors (invalid email, blocked domain, etc.)
						var error = response.errorMessages || {};
						OC.dialogs.alert(
							error.email || t('guests', 'Error while sharing'), // text
							t('guests', 'Error') // title
						);
						if (callbacks.error) {
							callbacks.error(error.email);
						}
					}
				} else {
					// Other HTTP errors
					var response;
					try {
						response = JSON.parse(xhr.responseText);
						var error = response.errorMessages || response;
						OC.dialogs.alert(
							error.email || error.message || t('guests', 'Error while sharing'),
							t('guests', 'Error')
						);
						if (callbacks.error) {
							callbacks.error(error.email || error.message);
						}
					} catch (e) {
						OC.dialogs.alert(
							t('guests', 'Error while sharing'),
							t('guests', 'Error')
						);
						if (callbacks.error) {
							callbacks.error();
						}
					}
				}
			});
		},
	};

	OCA.Guests.GuestShare = GuestShare;

	OCA.Guests.initGuestSharePlugin = function() {
		OC.Plugins.register('OC.Share.ShareDialogView', {
			attach: function (obj) {
				var self = this;

				// Override ShareDialogView
				var batchCall = obj._getUsersForBatchAction;
				obj._getUsersForBatchAction = function(search, response) {
					var users = Array.from(new Set(search.split(this.batchActionSeparator)));
					var existingShares = this.model.get('shares');

					return batchCall.call(this, search).then(function(res) {
						// add potential guests to the suggestions
						for (var i = 0; i < users.length; i++) {
							var user = users[i].trim();
							var newGuest = true;
							if (OC.validateEmail(user) && self._isPlainEmail(user)) {
								// don't add new users that have been added by core already
								for (var j = 0; j < res.found.length; j++) {
									if (res.found[j].shareWith === user) {
										newGuest = false;
										break;
									}
								}

								// don't add existing shares
								for (j= 0; j <  existingShares.length; j++) {
									if (existingShares[j].share_type === OC.Share.SHARE_TYPE_USER
										&& user === existingShares[j].share_with) {
										newGuest = false;
										break;
									}
								}

								// filter out blacklisted domains
								if (self._domainIsBlacklisted(user)) {
									newGuest = false;
								}

								if (newGuest) {
									res.found.push({
										shareType: OC.Share.SHARE_TYPE_USER,
										shareWith: user,
										userType: OC.User.USER_TYPE_GUEST
									});

									var index = res.notFound.indexOf(user);
									if (index !== -1) {
										res.notFound.splice(index, 1);
									}
								}
							}
						}

						return new Promise(function(resolve, reject) {
							resolve(res);
						})
					});
				};

				obj._getBatchActionLabel = function() {
					return t('guests', 'Add multiple users and guests');
				};

				var oldHandler = obj.autocompleteHandler;
				obj.autocompleteHandler = function(search, response) {

					return oldHandler.call(obj, search, function(result, xhrResult) {
						// no xhrResult means batch action, hence no need to fetch stuff anymore
						if (!xhrResult) {
							return response(result, xhrResult);
						}

						var searchTerm = search.term.trim();

						// Add potential guests to the suggestions
						if (OC.validateEmail(searchTerm) && self._isPlainEmail(searchTerm)) {
							// FIXME: will need some new hooks in core to be able to do this in a clean way
							if (!result || !result.length) {
								// no results, need to hack the message and still display something
								$('.shareWithField')
									.removeClass('error')
									.tooltip('hide')
									.autocomplete("option", "autoFocus", true);
								result = [];
							}

							// only allow guest creation entry if there is no exact match (by user id or email, decided by the server)
							var provideGuestEntry = false;

							if (xhrResult
								&& xhrResult.ocs.meta.statuscode === 100
								&& xhrResult.ocs.data.exact.users.length === 0
							) {
								provideGuestEntry = true;
							}

							// compatibility with OC <= 10.0.3 where xhrResult is not available
							// here we always show the entry as we don't know about exact matches,
							// and the backend might block the request if the guest is referring
							// to an existing email address
							if (!xhrResult) {
								var lowerSearchTerm = searchTerm.toLowerCase();
								if (!_.find(result, function(entry) {
									if (entry && entry.value
										&& entry.value.shareType === OC.Share.SHARE_TYPE_USER
										&& entry.value.shareWith.toLowerCase() === lowerSearchTerm) {
										return true;
									}
									return false;
								})) {
									provideGuestEntry = true;
								}
							}

							if (self._domainIsBlacklisted(searchTerm)) {
								provideGuestEntry = false;
							}

							if (provideGuestEntry) {
								// An den Anfang, nicht ans Ende: der Kern bietet für jede
								// Adresse mit @ zuerst „Verbunden zu anderer Instanz“ an
								// (Verbund-Freigabe). Wer eine E-Mail eintippt, meint fast
								// immer den Gast; der Verbund-Eintrag stand davor und
								// endete in „nicht gefunden … Server nicht erreichbar“.
								result.unshift({
									label: t('guests', 'Add guest: {email}', {email: searchTerm}),
									value: {
										shareType: OC.Share.SHARE_TYPE_USER,
										shareWith: searchTerm,
										userType: OC.User.USER_TYPE_GUEST
									}
								});
							}
						}
						response(result, xhrResult);
					})
				};

				obj._onSelectRecipient = function (e, s) {
					e.preventDefault();

					var $this = $(e.target),
						$loading = obj.$el.find('.shareWithLoading');

					$this.attr('disabled', true).val(s.item.label);
					$loading.removeClass('hidden').addClass('inlineblock');

					if (s.item.failedBatch && s.item.failedBatch.length) {
						obj._showFailedBatchSharees(s.item.failedBatch);
					}

					var shares = s.item.batch || [s.item.value];

					for (var i = 0; i < shares.length; i++) {
						var share = shares[i];
						if (share.shareType === OC.Share.SHARE_TYPE_USER) {
							// Guest user creation happens via UsersController.
							if (share.userType === OC.User.USER_TYPE_GUEST && OC.validateEmail(share.shareWith)) {
								GuestShare.addGuest(obj.model, share.shareWith, {
									success: function () {
										$this.val('').attr('disabled', false);
										$loading.addClass('hidden').removeClass('inlineblock');
									},
									error: (function (adresse) {
										return function () {
											// Im Feld steht während des Anlegens der Vorschlagstext
											// („Add guest: …“). Blieb er nach einem Fehler
											// stehen, suchte der Dialog damit weiter und legte beim
											// nächsten Enter eine Verbund-Freigabe an genau diesen
											// Text an (Protokoll 21.09.: „Failed to notify remote
											// server … Add Guest User: …“). Zurück auf die Adresse.
											$this.val(adresse).attr('disabled', false);
											$loading.addClass('hidden').removeClass('inlineblock');
										};
									})(share.shareWith)
								});
							} else {
								// Regular user sharing
								obj.model.addShare(share, {
									success: function () {
										$this.val('').attr('disabled', false);
										$loading.addClass('hidden').removeClass('inlineblock');
									}, error: function (obj, msg) {
										OC.Notification.showTemporary(msg);
										$this.attr('disabled', false).autocomplete('search', $this.val());
										$loading.addClass('hidden').removeClass('inlineblock');
									}
								});
							}
						} else {
							obj.model.addShare(share, {
								success: function () {
									$this.val('').attr('disabled', false);
									$loading.addClass('hidden').removeClass('inlineblock');
								},
								error: function (obj, msg) {
									OC.Notification.showTemporary(msg);
									$this.attr('disabled', false).autocomplete('search', $this.val());
									$loading.addClass('hidden').removeClass('inlineblock');
								}
							});
						}
					}
				};
			},

			/**
			 * Port oder Pfad im Domainteil (lena@host:8080, max@host/cloud) ist
			 * eine Cloud-ID, keine Mailadresse: Der Server lehnt sie als Gast ab
			 * (422), der Kern prüft mit OC.validateEmail nur grob.
			 */
			_isPlainEmail: function(email) {
				var at = email.lastIndexOf('@');
				return at > 0 && !/[:\/]/.test(email.slice(at + 1));
			},

			_domainIsBlacklisted: function(email) {
				if (oc_appconfig.guests && oc_appconfig.guests.blockdomains) {
					for (var i = 0 ; i < oc_appconfig.guests.blockdomains.length; i++) {
						if (email.endsWith('@' + oc_appconfig.guests.blockdomains[i])) {
							return true;
						}
					}
				}

				return false;
			}
		});
	};

})(OC, OCA);
