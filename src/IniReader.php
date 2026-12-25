<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	@author		Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright	2021 Ceus Media
 */
namespace CeusMedia\HydrogenSourceIndexer;

use CeusMedia\Common\ADT\Collection\Dictionary as Dictionary;
use CeusMedia\Common\FS\File\INI\Reader as IniFileReader;

use DomainException;

/**
 *	@author		Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright	2021 Ceus Media
 */
class IniReader extends Dictionary
{
	use CustomFileTrait;

	/**	@var	string		$fileName	Name of settings file */
	protected string $fileName	= '.index.ini';

	/**
	 *	@access		public
	 *	@param		array|string	$sourceOrArray	Path to module source root or initial dictionary
	 *	@param		bool		$caseSensitive	Flag: be case-sensitive on pair keys
	 *	@return		void
	 */
	public function __construct( array|string $sourceOrArray = [], bool $caseSensitive = TRUE )
	{
		if( !is_string( $sourceOrArray ) ){
			parent::__construct( $sourceOrArray, $caseSensitive );
			return;
		}
		$this->setSourcePath( $sourceOrArray );
		try{
			$filePath	= $this->getCustomFile( $this->fileName );
		}
		catch( DomainException $e ){
			die( $e->getMessage() );
		}
		parent::__construct( array_merge( [
			'id'				=> NULL,
			'title'				=> NULL,
			'url'				=> NULL,
			'description'		=> NULL,
		], IniFileReader::loadArray( $filePath ) ), $caseSensitive );
	}
}
