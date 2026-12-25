<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	@author		Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright	2021 Ceus Media
 */
namespace CeusMedia\HydrogenSourceIndexer;

use CeusMedia\Common\CLI;
use CeusMedia\Common\Env;
use CeusMedia\Common\CLI\ArgumentParser as CliArgumentParser;
use CeusMedia\Common\FS\File\Writer as FileWriter;

/**
 *	@author		Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright	2021 Ceus Media
 */
class App
{
	/**	@var	ComposerSupport	$composerSupport		Component to read composer information */
	protected ComposerSupport $composerSupport;

	/**	@var	list<string>	$neededComposerPackages	List of needed composer packages */
	protected array $neededComposerPackages		= [
		'ceus-media/common',
		'ceus-media/hydrogen-framework',
	];

	/**	@var	ModuleIndex		$moduleIndex	Component to list modules */
	protected ModuleIndex $moduleIndex;

	/**	@var	IniReader		$settings */
	protected IniReader $settings;

	/**	@var	string			$pathSource */
	protected string $pathSource;

	/**
	 *	@access		public
	 *	@return		never-return
	 */
	public function __construct( string $pathSource )
	{
		if( !Env::isCli() )
			die( 'This application is for CLI use, only.' );

		$this->pathSource		= $pathSource;
		$this->composerSupport	= new ComposerSupport();
		$this->checkComposerPackages();
		$this->moduleIndex		= new ModuleIndex( $pathSource );
		$this->moduleIndex->setMode( ModuleIndex::MODE_FULL );
		$this->settings			= new IniReader( $pathSource );
		/** @var list<string> $commands */
		$commands	= CliArgumentParser::parseFromCurrentCall()[0];
		$command	= current( $commands );
		$pathTarget	= preg_replace( "@src/?$@", '', $this->pathSource );
		switch( $command ){
			case 'serial':
				$renderer	= new SerialRenderer();
				$renderer->setSettings( $this->settings );
				$renderer->setModules( $this->moduleIndex->index() );
				FileWriter::save( $pathTarget.'index.serial', $renderer->render() );
				echo 'Created index.serial.'.PHP_EOL;
				break;
			case 'json':
			case 'json-dev':
				$renderer	= new JsonRenderer();
				$renderer->setSettings( $this->settings );
				$renderer->setModules( $this->moduleIndex->index() );
				$renderer->setPrettyPrint( $command === 'json-dev' );
				FileWriter::save( $pathTarget.'index.json', $renderer->render() );
				echo 'Created index.json.'.PHP_EOL;
				break;
			case 'html':
				$renderer	= new HtmlRenderer();
				$renderer->setSourcePath( $this->pathSource );
				$renderer->setSettings( $this->settings );
				$renderer->setModules( $this->moduleIndex->index( ModuleIndex::MODE_FULL ) );
				$renderer->setMode( ModuleIndex::MODE_FULL );
				FileWriter::save( $pathTarget.'index.html', $renderer->render() );
				echo 'Created index.html.'.PHP_EOL;
				break;
			default:
				print( 'Usage: php index.php COMMAND'.PHP_EOL );
				print( 'Commands:'.PHP_EOL );
				print( '  serial - creates serial index'.PHP_EOL );
				print( '  json   - creates JSON index'.PHP_EOL );
				print( '  html   - creates HTML index'.PHP_EOL );
				die();
		}
		exit;
	}

	/**
	 *	@access		protected
	 *	@return		void
	 */
	protected function checkComposerPackages(): void
	{
		foreach( $this->neededComposerPackages as $neededPackage )
			if( !$this->composerSupport->isInstalledPackage( $neededPackage ) )
				die( 'Package "'.$neededPackage.'" needs to be installed (using composer).' );
	}
}
