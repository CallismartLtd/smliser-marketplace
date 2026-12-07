<?php
/**
 * Entry point for the official marketplace hosted app types.
 */

declare( strict_types=1 );

namespace Callismart\SmliserOfficialMarketplace;

use Callismart\SmliserOfficialMarketplace\Console\MarketplaceCommand;
use Callismart\SmliserOfficialMarketplace\HostedApps\SmliserExtension;
use Callismart\SmliserOfficialMarketplace\HostedApps\SmliserTheme;
use Callismart\SmliserOfficialMarketplace\Repositories\SmliserExtensionRepository;
use Callismart\SmliserOfficialMarketplace\Repositories\SmliserThemeRepository;
use SmartLicenseServer\Console\CommandRegistry;
use SmartLicenseServer\Core\Container\Container;
use SmartLicenseServer\Environments\Application\Extensions\ExtensionInterface;
use SmartLicenseServer\Environments\Application\Extensions\ExtensionLibraries;
use SmartLicenseServer\HostedApps\HostedAppsRegistry;

/**
 * Registers official Smliser products with the hosted app service.
 */
final class OfficialHostedAppTypes implements ExtensionInterface {

	public function register( Container $container ) : void {
		// The Composer packages bundled in the release ZIP (the update client).
		// Smart License Server versions after 0.6.0 load them from vendor/ itself and
		// refuse extensions that register a class loader; older versions need
		// the bundled autoloader.
		if ( ! class_exists( ExtensionLibraries::class ) ) {
			$autoload = dirname( __DIR__ ) . '/vendor/autoload.php';

			if ( is_file( $autoload ) ) {
				require_once $autoload;
			}
		}

		$registry = HostedAppsRegistry::instance( $container );

		$registry->register(
			'smliser-theme',
			[
				'class'                   => SmliserTheme::class,
				'directory_class'         => SmliserThemeRepository::class,
				'labels'                  => [ 'singular' => 'Smliser Theme', 'plural' => 'Smliser Themes' ],
				'description'             => 'Upload themes for Smliser applications.',
				'icon'                    => 'ti ti-palette',
				'storage_dir'             => 'smliser-theme',
				'requires_attestation'    => true,
			]
		);

		$registry->register(
			'smliser-extension',
			[
				'class'                   => SmliserExtension::class,
				'directory_class'         => SmliserExtensionRepository::class,
				'labels'                  => [ 'singular' => 'Smliser Extension', 'plural' => 'Smliser Extensions' ],
				'description'             => 'Upload extensions for Smliser applications.',
				'icon'                    => 'ti ti-puzzle',
				'storage_dir'             => 'smliser-extension',
				'requires_attestation'    => true,
			]
		);
	}

	public function boot( Container $container ) : void {
		// `smliser marketplace`: the license and updates of this extension.
		if ( \is_cli() ) {
			CommandRegistry::instance( $container )->register_command( MarketplaceCommand::class );
		}
	}
}
