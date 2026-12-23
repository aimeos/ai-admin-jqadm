<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2020-2022
 * @package Admin
 * @subpackage JQAdm
 */


namespace Aimeos\Admin\JQAdm\Review;

sprintf( 'marketing' ); // for translation
sprintf( 'review' ); // for translation


/**
 * Default implementation of review JQAdm client.
 *
 * @package Admin
 * @subpackage JQAdm
 */
class Standard
	extends \Aimeos\Admin\JQAdm\Common\Admin\Factory\Base
	implements \Aimeos\Admin\JQAdm\Common\Admin\Factory\Iface
{
	/** admin/jqadm/review/name
	 * Class name of the used account favorite client implementation
	 *
	 * Each default admin client can be replace by an alternative imlementation.
	 * To use this implementation, you have to set the last part of the class
	 * name as configuration value so the client factory knows which class it
	 * has to instantiate.
	 *
	 * For example, if the name of the default class is
	 *
	 *  \Aimeos\Admin\JQAdm\Review\Standard
	 *
	 * and you want to replace it with your own version named
	 *
	 *  \Aimeos\Admin\JQAdm\Review\Myfavorite
	 *
	 * then you have to set the this configuration option:
	 *
	 *  admin/jqadm/review/name = Myfavorite
	 *
	 * The value is the last part of your own class name and it's case sensitive,
	 * so take care that the configuration value is exactly named like the last
	 * part of the class name.
	 *
	 * The allowed characters of the class name are A-Z, a-z and 0-9. No other
	 * characters are possible! You should always start the last part of the class
	 * name with an upper case character and continue only with lower case characters
	 * or numbers. Avoid chamel case names like "MyFavorite"!
	 *
	 * @param string Last part of the class name
	 * @since 2017.07
	 * @category Developer
	 */


	/**
	 * Batch update of a resource
	 *
	 * @return string|null Output to display
	 */
	public function batch() : ?string
	{
		$view = $this->view();
		$status = $view->param( 'item/review.status', '' );

		// Reviews are customer content, only their moderation status can be changed in bulk
		if( !empty( $ids = $view->param( 'id' ) ) && $status !== '' && $view->access( ['super', 'admin'] ) )
		{
			$manager = \Aimeos\MShop::create( $this->context(), 'review' );
			$filter = $manager->filter()->add( ['review.id' => $ids] )->slice( 0, (int) count( (array) $ids ) );
			$items = $manager->search( $filter, $this->getDomains() );

			foreach( $items as $item ) {
				$item->setStatus( (int) $status );
			}

			$view->items = $items;

			foreach( $this->getSubClients() as $client ) {
				$client->batch();
			}

			// recount the rating only once per rated item and only if a review status changed
			$changed = [];
			foreach( $items as $item )
			{
				if( $item->isModified() ) {
					$changed[$item->getDomain() . '-' . $item->getRefId()] = $item;
				}
			}

			$manager->save( $items );
			$this->update( $changed );
		}

		return $this->redirect( 'review', 'search', null, 'save' );
	}


	/**
	 * Deletes a resource
	 *
	 * @return string|null HTML output
	 */
	public function delete() : ?string
	{
		$view = $this->view();
		$context = $this->context();

		if( !$view->access( ['super', 'admin'] ) )
		{
			$msg = $context->translate( 'admin', 'Deleting reviews is not allowed' );
			throw new \Aimeos\Admin\JQAdm\Exception( $msg );
		}

		$manager = \Aimeos\MShop::create( $context, 'review' );
		$manager->begin();

		try
		{
			if( ( $ids = $view->param( 'id' ) ) === null )
			{
				$msg = $context->translate( 'admin', 'Required parameter "%1$s" is missing' );
				throw new \Aimeos\Admin\JQAdm\Exception( sprintf( $msg, 'id' ) );
			}

			$search = $manager->filter()->slice( 0, count( (array) $ids ) );
			$search->setConditions( $search->compare( '==', 'review.id', $ids ) );
			$items = $manager->search( $search );

			foreach( $items as $item )
			{
				$view->item = $item;
				parent::delete();
			}

			$manager->delete( $items->toArray() );
			$manager->commit();

			$this->update( $items->toArray() )->redirect( 'review', 'search', null, 'delete' );
		}
		catch( \Exception $e )
		{
			$manager->rollback();
			$this->report( $e, 'delete' );
		}

		return $this->search();
	}


	/**
	 * Returns a single resource
	 *
	 * @return string|null HTML output
	 */
	public function get() : ?string
	{
		$view = $this->object()->data( $this->view() );

		try
		{
			if( ( $id = $view->param( 'id' ) ) === null )
			{
				$msg = $this->context()->translate( 'admin', 'Required parameter "%1$s" is missing' );
				throw new \Aimeos\Admin\JQAdm\Exception( sprintf( $msg, 'id' ) );
			}

			$manager = \Aimeos\MShop::create( $this->context(), 'review' );

			$view->item = $manager->get( $id );
			$view->itemSubparts = $this->getSubClientNames();
			$view->itemData = $this->toArray( $view->item );
			$view->itemBody = parent::get();
		}
		catch( \Exception $e )
		{
			$this->report( $e, 'get' );
		}

		return $this->render( $view );
	}


	/**
	 * Saves the data
	 *
	 * @return string|null HTML output
	 */
	public function save() : ?string
	{
		$view = $this->view();

		$manager = \Aimeos\MShop::create( $this->context(), 'review' );
		$manager->begin();

		try
		{
			$item = $this->fromArray( $view->param( 'item', [] ) );
			$view->item = $item->getId() ? $item : $manager->save( $item );
			$view->itemBody = parent::save();

			$item = $manager->save( clone $view->item );
			$manager->commit();

			return $this->update( [$item] )->redirect( 'review', $view->param( 'next' ), $view->item->getId(), 'save' );
		}
		catch( \Exception $e )
		{
			$manager->rollback();
			$this->report( $e, 'save' );
		}

		return $this->create();
	}


	/**
	 * Returns a list of resource according to the conditions
	 *
	 * @return string|null HTML output
	 */
	public function search() : ?string
	{
		$view = $this->view();

		try
		{
			$total = 0;
			$params = $this->storeFilter( $view->param(), 'review' );
			$manager = \Aimeos\MShop::create( $this->context(), 'review' );

			$search = $manager->filter();
			$search->setSortations( [$search->sort( '-', 'review.ctime' )] );
			$search = $this->initCriteria( $search, $params );

			$view->items = $manager->search( $search, [], $total );
			$view->filterAttributes = $manager->getSearchAttributes( true );
			$view->filterOperators = $search->getOperators();
			$view->itemBody = parent::search();
			$view->total = $total;
		}
		catch( \Exception $e )
		{
			$this->report( $e, 'search' );
		}

		/** admin/jqadm/review/template-list
		 * Relative path to the HTML body template for the review list.
		 *
		 * The template file contains the HTML code and processing instructions
		 * to generate the result shown in the body of the frontend. The
		 * configuration string is the path to the template file relative
		 * to the templates directory (usually in admin/jqadm/templates).
		 *
		 * You can overwrite the template file configuration in extensions and
		 * provide alternative templates. These alternative templates should be
		 * named like the default one but with the string "default" replaced by
		 * an unique name. You may use the name of your project for this. If
		 * you've implemented an alternative client class as well, "default"
		 * should be replaced by the name of the new class.
		 *
		 * @param string Relative path to the template creating the HTML code
		 * @since 2016.04
		 * @category Developer
		 */
		$tplconf = 'admin/jqadm/review/template-list';
		$default = 'review/list';

		return $view->render( $view->config( $tplconf, $default ) );
	}


	/**
	 * Returns the sub-client given by its name.
	 *
	 * @param string $type Name of the client type
	 * @param string|null $name Name of the sub-client (Default if null)
	 * @return \Aimeos\Admin\JQAdm\Iface Sub-client object
	 */
	public function getSubClient( string $type, string $name = null ) : \Aimeos\Admin\JQAdm\Iface
	{
		/** admin/jqadm/review/decorators/excludes
		 * Excludes decorators added by the "common" option from the review JQAdm client
		 *
		 * Decorators extend the functionality of a class by adding new aspects
		 * (e.g. log what is currently done), executing the methods of the underlying
		 * class only in certain conditions (e.g. only for logged in users) or
		 * modify what is returned to the caller.
		 *
		 * This option allows you to remove a decorator added via
		 * "client/jqadm/common/decorators/default" before they are wrapped
		 * around the JQAdm client.
		 *
		 *  admin/jqadm/review/decorators/excludes = array( 'decorator1' )
		 *
		 * This would remove the decorator named "decorator1" from the list of
		 * common decorators ("\Aimeos\Admin\JQAdm\Common\Decorator\*") added via
		 * "client/jqadm/common/decorators/default" to the JQAdm client.
		 *
		 * @param array List of decorator names
		 * @since 2020.10
		 * @category Developer
		 * @see admin/jqadm/common/decorators/default
		 * @see admin/jqadm/review/decorators/global
		 * @see admin/jqadm/review/decorators/local
		 */

		/** admin/jqadm/review/decorators/global
		 * Adds a list of globally available decorators only to the review JQAdm client
		 *
		 * Decorators extend the functionality of a class by adding new aspects
		 * (e.g. log what is currently done), executing the methods of the underlying
		 * class only in certain conditions (e.g. only for logged in users) or
		 * modify what is returned to the caller.
		 *
		 * This option allows you to wrap global decorators
		 * ("\Aimeos\Admin\JQAdm\Common\Decorator\*") around the JQAdm client.
		 *
		 *  admin/jqadm/review/decorators/global = array( 'decorator1' )
		 *
		 * This would add the decorator named "decorator1" defined by
		 * "\Aimeos\Admin\JQAdm\Common\Decorator\Decorator1" only to the JQAdm client.
		 *
		 * @param array List of decorator names
		 * @since 2020.10
		 * @category Developer
		 * @see admin/jqadm/common/decorators/default
		 * @see admin/jqadm/review/decorators/excludes
		 * @see admin/jqadm/review/decorators/local
		 */

		/** admin/jqadm/review/decorators/local
		 * Adds a list of local decorators only to the review JQAdm client
		 *
		 * Decorators extend the functionality of a class by adding new aspects
		 * (e.g. log what is currently done), executing the methods of the underlying
		 * class only in certain conditions (e.g. only for logged in users) or
		 * modify what is returned to the caller.
		 *
		 * This option allows you to wrap local decorators
		 * ("\Aimeos\Admin\JQAdm\Review\Decorator\*") around the JQAdm client.
		 *
		 *  admin/jqadm/review/decorators/local = array( 'decorator2' )
		 *
		 * This would add the decorator named "decorator2" defined by
		 * "\Aimeos\Admin\JQAdm\Review\Decorator\Decorator2" only to the JQAdm client.
		 *
		 * @param array List of decorator names
		 * @since 2020.10
		 * @category Developer
		 * @see admin/jqadm/common/decorators/default
		 * @see admin/jqadm/review/decorators/excludes
		 * @see admin/jqadm/review/decorators/global
		 */
		return $this->createSubClient( 'review/' . $type, $name );
	}


	/**
	 * Returns the list of sub-client names configured for the client.
	 *
	 * @return array List of JQAdm client names
	 */
	protected function getSubClientNames() : array
	{
		/** admin/jqadm/review/subparts
		 * List of JQAdm sub-clients rendered within the review section
		 *
		 * The output of the frontend is composed of the code generated by the JQAdm
		 * clients. Each JQAdm client can consist of serveral (or none) sub-clients
		 * that are responsible for rendering certain sub-parts of the output. The
		 * sub-clients can contain JQAdm clients themselves and therefore a
		 * hierarchical tree of JQAdm clients is composed. Each JQAdm client creates
		 * the output that is placed inside the container of its parent.
		 *
		 * At first, always the JQAdm code generated by the parent is printed, then
		 * the JQAdm code of its sub-clients. The order of the JQAdm sub-clients
		 * determines the order of the output of these sub-clients inside the parent
		 * container. If the configured list of clients is
		 *
		 *  array( "subclient1", "subclient2" )
		 *
		 * you can easily change the order of the output by reordering the subparts:
		 *
		 *  admin/jqadm/<clients>/subparts = array( "subclient1", "subclient2" )
		 *
		 * You can also remove one or more parts if they shouldn't be rendered:
		 *
		 *  admin/jqadm/<clients>/subparts = array( "subclient1" )
		 *
		 * As the clients only generates structural JQAdm, the layout defined via CSS
		 * should support adding, removing or reordering content by a fluid like
		 * design.
		 *
		 * @param array List of sub-client names
		 * @since 2020.10
		 * @category Developer
		 */
		return $this->context()->config()->get( 'admin/jqadm/review/subparts', [] );
	}


	/**
	 * Creates new and updates existing items using the data array
	 *
	 * @param array $data Data array
	 * @return \Aimeos\MShop\Review\Item\Iface New review item object
	 */
	protected function fromArray( array $data ) : \Aimeos\MShop\Review\Item\Iface
	{
		$context = $this->context();
		$manager = \Aimeos\MShop::create( $context, 'review' );

		if( ( $id = $data['review.id'] ?? null ) == null )
		{
			$msg = $context->translate( 'admin', 'Deleting reviews is not allowed' );
			throw new \Aimeos\Admin\JQAdm\Exception( $msg );
		}

		$item = $manager->get( $id );

		if( $this->view()->access( ['super', 'admin'] ) ) {
			$item->setStatus( (int) $data['review.status'] ?? 1 );
		}

		return $item->setResponse( $data['review.response'] ?? '' )->setName( $data['review.name'] ?? '' );
	}


	/**
	 * Constructs the data array for the view from the given item
	 *
	 * @param \Aimeos\MShop\Review\Item\Iface $item Review item object
	 * @return string[] Multi-dimensional associative list of item data
	 */
	protected function toArray( \Aimeos\MShop\Review\Item\Iface $item, bool $copy = false ) : array
	{
		return $item->toArray( true );
	}


	/**
	 * Returns the rendered template including the view data
	 *
	 * @param \Aimeos\Base\View\Iface $view View object with data assigned
	 * @return string HTML output
	 */
	protected function render( \Aimeos\Base\View\Iface $view ) : string
	{
		/** admin/jqadm/review/template-item
		 * Relative path to the HTML body template for the review item.
		 *
		 * The template file contains the HTML code and processing instructions
		 * to generate the result shown in the body of the frontend. The
		 * configuration string is the path to the template file relative
		 * to the templates directory (usually in admin/jqadm/templates).
		 *
		 * You can overwrite the template file configuration in extensions and
		 * provide alternative templates. These alternative templates should be
		 * named like the default one but with the string "default" replaced by
		 * an unique name. You may use the name of your project for this. If
		 * you've implemented an alternative client class as well, "default"
		 * should be replaced by the name of the new class.
		 *
		 * @param string Relative path to the template creating the HTML code
		 * @since 2016.04
		 * @category Developer
		 */
		$tplconf = 'admin/jqadm/review/template-item';
		$default = 'review/item';

		return $view->render( $view->config( $tplconf, $default ) );
	}


	/**
	 * Updates the average rating and the number of ratings in the domain item
	 *
	 * @param \Aimeos\MShop\Review\Item\Iface[] $item List of review items with domain and refid
	 * @return \Aimeos\Admin\JQAdm\Iface Admin client for fluent interface
	 */
	protected function update( array $items ) : \Aimeos\Admin\JQAdm\Iface
	{
		$tags = [];
		$context = $this->context();
		$manager = \Aimeos\MShop::create( $context, 'review' );

		foreach( $items as $item )
		{
			$domain = $item->getDomain();
			$filter = $manager->filter( true )->add( [
				'review.refid' => $item->getRefId(),
				'review.domain' => $domain,
				'review.status' => 1
			] )->slice( 0, PHP_INT_MAX ); // all reviews up to mshop/common/manager/aggregate/limit

			$rateManager = \Aimeos\MShop::create( $context, $domain === 'product' ? 'index' : $domain );
			$entry = $manager->aggregate( $filter, 'review.refid', 'review.rating', 'rate' )->first( [] );

			if( !empty( $cnt = current( $entry ) ) ) {
				$rateManager->rate( $item->getRefId(), key( $entry ) / $cnt, $cnt );
			} else {
				$rateManager->rate( $item->getRefId(), 0, 0 );
			}

			$tags[$domain] = $domain;
			$tags[] = $domain . '-' . $item->getRefId();
		}

		if( !empty( $tags ) ) {
			$context->cache()->deleteByTags( $tags );
		}

		return $this;
	}
}
