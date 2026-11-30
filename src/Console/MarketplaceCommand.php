<?php
/**
 * Marketplace console command class file.
 */

declare( strict_types=1 );

namespace Callismart\SmliserOfficialMarketplace\Console;

use Callismart\SmliserOfficialMarketplace\Licensing\MarketplaceLicense;
use Callismart\SmliserUpdateClient\Licensing\LicenseException;
use Callismart\SmliserUpdateClient\UpdateClientException;
use RuntimeException;
use SmartLicenseServer\Console\CommandInput;
use SmartLicenseServer\Console\Commands\AbstractCommand;
use SmartLicenseServer\Console\Contracts\InputInterface;
use SmartLicenseServer\Console\Contracts\OutputInterface;
use SmartLicenseServer\Console\ScriptName;
use SmartLicenseServer\Environments\Application\Extensions\ExtensionInstaller;

/**
 * `smliser marketplace`: the license and updates of this extension.
 */
final class MarketplaceCommand extends AbstractCommand {

	public function __construct(
		private MarketplaceLicense $license,
		private ExtensionInstaller $installer,
		InputInterface $io,
		OutputInterface $output,
		ScriptName $script_name
	) {
		parent::__construct( $io, $output, $script_name );
	}

	public static function name() : string {
		return 'marketplace';
	}

	/**
	 * Smart License Server 0.5.0 files custom commands by get_id() (fixed
	 * in later versions, which use name()).
	 *
	 * @return string
	 */
	public static function get_id() : string {
		return self::name();
	}

	public function description() : string {
		return 'Manage the license and updates of the Smliser Official Marketplace extension.';
	}

	public function help() : string {
		return implode( PHP_EOL, [
			'  license <service-id> <license-key>  Activate the extension license on this site.',
			'  status                              Show the license status the marketplace reports.',
			'  remove                              Stop using the license on this site, so it can be used elsewhere.',
			'  update                              Install a newer version of this extension, if there is one.',
			'  update --check                      Only say whether a newer version exists.',
			'',
			'The license is the one bought for "' . MarketplaceLicense::APP_SLUG . '" on ' . MarketplaceLicense::HOST . '.',
		] );
	}

	public function get_subcommands() : array {
		return [
			'license' => [ $this, 'handle_license' ],
			'status'  => [ $this, 'handle_status' ],
			'remove'  => [ $this, 'handle_remove' ],
			'update'  => [ $this, 'handle_update' ],
			'help'    => [ $this, 'handle_help' ],
		];
	}

	public function run( CommandInput $input ) : int {
		return $this->handle_status( $input );
	}

	/**
	 * Activate a license.
	 */
	public function handle_license( CommandInput $input ) : int {
		$service_id  = trim( (string) $input->get_argument( 0, '' ) );
		$license_key = trim( (string) $input->get_argument( 1, '' ) );

		if ( '' === $service_id || '' === $license_key ) {
			$this->output->error( sprintf( 'Usage: %s <service-id> <license-key>', $this->command_prefix( 'license' ) ) );
			return 1;
		}

		try {
			$this->license->activate( $service_id, $license_key );
		} catch ( LicenseException $e ) {
			$this->output->error( 'The license was not activated: ' . $e->getMessage() );
			return 1;
		}

		$this->output->success( sprintf( 'The license %s is active on this site.', $service_id ) );

		return $this->handle_status( $input );
	}

	/**
	 * Show the license status.
	 */
	public function handle_status( CommandInput $input ) : int {
		$client = $this->license->client();

		if ( null === $client ) {
			$this->output->warning( sprintf( 'No license is saved. Run `%s`.', $this->command_prefix( 'license' ) . ' <service-id> <license-key>' ) );
			return 1;
		}

		try {
			$status = $client->status();
		} catch ( LicenseException $e ) {
			$this->output->error( 'The marketplace could not be asked: ' . $e->getMessage() );
			return 1;
		}

		$this->output->table( [ 'License', 'Status', 'Expires', 'Downloads on this site' ], [ [
			(string) $this->license->service_id(),
			$status->license_status,
			$status->license_expiry ?? 'never',
			$status->token_valid ? 'allowed' : 'not allowed' . ( null !== $status->token_error ? ' (' . $status->token_error . ')' : '' ),
		] ] );

		return $status->is_servable() ? 0 : 1;
	}

	/**
	 * Stop using the license on this site.
	 */
	public function handle_remove( CommandInput $input ) : int {
		$client = $this->license->client();

		if ( null === $client ) {
			$this->output->info( 'No license is saved.' );
			return 0;
		}

		try {
			$client->uninstall();
		} catch ( LicenseException $e ) {
			$this->output->error( 'The marketplace could not be told: ' . $e->getMessage() . ' The license is still saved; try again.' );
			return 1;
		}

		$this->license->forget();
		$this->output->success( 'This site no longer uses the license.' );

		return 0;
	}

	/**
	 * Check for, download and install a newer version of this extension.
	 */
	public function handle_update( CommandInput $input ) : int {
		$installed = $this->installed_version();
		$updates   = $this->license->updates();

		try {
			$release = $updates->check( $installed );
		} catch ( UpdateClientException $e ) {
			$this->output->error( 'The marketplace could not be asked: ' . $e->getMessage() );
			return 1;
		}

		if ( null === $release ) {
			$this->output->success( sprintf( 'Version %s is the latest.', $installed ) );
			return 0;
		}

		$this->output->info( sprintf( 'Version %s is available (installed: %s)%s.', $release->version, $installed, $release->security ? ', a security release' : '' ) );

		if ( true === $input->get_option( 'check' ) ) {
			return 0;
		}

		$dir = sys_get_temp_dir() . '/smliser-marketplace-' . bin2hex( random_bytes( 4 ) );

		if ( ! @mkdir( $dir, 0700 ) ) {
			$this->output->error( sprintf( 'Could not create %s for the download.', $dir ) );
			return 1;
		}

		try {
			$package = $updates->fetch( $release, $dir );

			// fetch() checked the marketplace signature and the checksum; the
			// installer accepts it as a trusted local package.
			$this->installer->install_zip( $package->path, null, null, true, true );
		} catch ( UpdateClientException $e ) {
			$this->output->error( 'The update was not downloaded: ' . $e->getMessage() );
			return 1;
		} catch ( RuntimeException $e ) {
			$this->output->error( 'The update was not installed: ' . $e->getMessage() );
			return 1;
		} finally {
			array_map( 'unlink', glob( $dir . '/*' ) ?: [] );
			@rmdir( $dir );
		}

		$this->output->success( sprintf( 'Updated to %s. It loads on the next request.', $release->version ) );

		return 0;
	}

	/**
	 * This extension's installed version, from its manifest.
	 *
	 * @return string
	 */
	private function installed_version() : string {
		$manifest = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/extension.json' ), true );

		return is_array( $manifest ) ? (string) ( $manifest['version'] ?? '0.0.0' ) : '0.0.0';
	}
}
