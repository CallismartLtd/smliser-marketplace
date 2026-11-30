<?php
/**
 * Marketplace license class file.
 */

declare( strict_types=1 );

namespace Callismart\SmliserOfficialMarketplace\Licensing;

use Callismart\SmliserUpdateClient\Endpoint;
use Callismart\SmliserUpdateClient\Licensing\LicenseClient;
use Callismart\SmliserUpdateClient\Licensing\LicenseCredentials;
use Callismart\SmliserUpdateClient\Licensing\LicensedTokenProvider;
use Callismart\SmliserUpdateClient\TrustPolicy;
use Callismart\SmliserUpdateClient\UpdateClient;
use SmartLicenseServer\Core\URLManager;
use SmartLicenseServer\HostedApps\HostingAttestation;
use SmartLicenseServer\SettingsAPI\Settings;

/**
 * The license of this extension, and its updates, on the official marketplace.
 *
 * The extension is sold on the marketplace as a hosted app, so only a
 * licensed installation can download it. The license (service ID and key)
 * is entered with `smliser marketplace license`; the download token and site
 * secret the marketplace returns are kept by SettingsLicenseStore.
 *
 * Downloads are trusted only when signed with the marketplace key Smart
 * License Server pins (HostingAttestation::MARKETPLACE_PUBLIC_KEY), the
 * same key that every installation checks marketplace packages against.
 */
final class MarketplaceLicense {

	/**
	 * API root of the official marketplace.
	 */
	public const API = 'https://smliser.callismart.com.ng/smliser/v1';

	/**
	 * Host the marketplace packages are signed by.
	 */
	public const HOST = 'smliser.callismart.com.ng';

	/**
	 * This extension's hosted app on the marketplace.
	 */
	public const APP_TYPE = 'smliser-extension';
	public const APP_SLUG = 'smliser-official-marketplace';

	/**
	 * Settings key of the license credentials.
	 */
	public const CREDENTIALS_KEY = 'smliser_official_marketplace_license';

	public function __construct(
		private Settings $settings,
		private URLManager $urls
	) {}

	/**
	 * Save the license and activate it on this site.
	 *
	 * @param string $service_id
	 * @param string $license_key
	 * @return LicenseClient The client, after a successful activation.
	 * @throws \Callismart\SmliserUpdateClient\Licensing\LicenseException When the marketplace refuses it; nothing is saved.
	 */
	public function activate( string $service_id, #[\SensitiveParameter] string $license_key ) : LicenseClient {
		$store  = new SettingsLicenseStore( $this->settings );
		$client = new LicenseClient(
			$this->endpoint(),
			self::APP_TYPE,
			self::APP_SLUG,
			new LicenseCredentials( trim( $service_id ), trim( $license_key ), $this->site_url() ),
			$store
		);

		// A license entered again replaces the state of the previous one.
		$store->clear();
		$client->activate();

		$this->settings->set( self::CREDENTIALS_KEY, [ 'service_id' => trim( $service_id ), 'license_key' => trim( $license_key ) ] );

		return $client;
	}

	/**
	 * The license client for the saved license, or null when none is saved.
	 *
	 * @return LicenseClient|null
	 */
	public function client() : ?LicenseClient {
		$saved = $this->settings->get( self::CREDENTIALS_KEY );

		if ( ! is_array( $saved ) || empty( $saved['service_id'] ) || empty( $saved['license_key'] ) ) {
			return null;
		}

		return new LicenseClient(
			$this->endpoint(),
			self::APP_TYPE,
			self::APP_SLUG,
			new LicenseCredentials( (string) $saved['service_id'], (string) $saved['license_key'], $this->site_url() ),
			new SettingsLicenseStore( $this->settings )
		);
	}

	/**
	 * The saved service ID, or null.
	 *
	 * @return string|null
	 */
	public function service_id() : ?string {
		$saved = $this->settings->get( self::CREDENTIALS_KEY );

		return is_array( $saved ) && ! empty( $saved['service_id'] ) ? (string) $saved['service_id'] : null;
	}

	/**
	 * Forget the license and its state on this site.
	 *
	 * @return void
	 */
	public function forget() : void {
		$this->settings->delete( self::CREDENTIALS_KEY );
		( new SettingsLicenseStore( $this->settings ) )->clear();
	}

	/**
	 * The update client, licensed when a license is saved.
	 *
	 * @return UpdateClient
	 */
	public function updates() : UpdateClient {
		$client = $this->client();

		return new UpdateClient(
			$this->endpoint(),
			self::APP_TYPE,
			self::APP_SLUG,
			TrustPolicy::host( [ self::HOST => HostingAttestation::MARKETPLACE_PUBLIC_KEY ] ),
			null,
			null === $client ? null : new LicensedTokenProvider( $client )
		);
	}

	/**
	 * The marketplace API.
	 *
	 * @return Endpoint
	 */
	private function endpoint() : Endpoint {
		return new Endpoint( self::API );
	}

	/**
	 * This site's address, which the license is activated for.
	 *
	 * @return string
	 */
	private function site_url() : string {
		return (string) $this->urls->url();
	}
}
