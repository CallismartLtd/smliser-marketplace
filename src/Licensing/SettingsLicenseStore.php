<?php
/**
 * License state store class file.
 */

declare( strict_types=1 );

namespace Callismart\SmliserOfficialMarketplace\Licensing;

use Callismart\SmliserUpdateClient\Licensing\LicenseState;
use Callismart\SmliserUpdateClient\Licensing\LicenseStoreInterface;
use SmartLicenseServer\SettingsAPI\Settings;

/**
 * Keeps the license state (download token and site secret) in the site settings.
 */
final class SettingsLicenseStore implements LicenseStoreInterface {

	/**
	 * Settings key.
	 */
	public const KEY = 'smliser_official_marketplace_license_state';

	public function __construct( private Settings $settings ) {}

	public function load() : ?LicenseState {
		$data = $this->settings->get( self::KEY );

		return is_array( $data ) ? LicenseState::from_array( $data ) : null;
	}

	public function save( LicenseState $state ) : void {
		$this->settings->set( self::KEY, $state->to_array() );
	}

	public function clear() : void {
		$this->settings->delete( self::KEY );
	}
}
