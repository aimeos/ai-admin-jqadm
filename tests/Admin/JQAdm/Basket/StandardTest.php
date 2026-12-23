<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org)2023-2026
 */


namespace Aimeos\Admin\JQAdm\Basket;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;


#[AllowMockObjectsWithoutExpectations]
class StandardTest extends \PHPUnit\Framework\TestCase
{
	private $context;
	private $object;
	private $view;


	protected function setUp() : void
	{
		$this->view = \TestHelper::view();
		$this->context = \TestHelper::context();

		$this->object = new \Aimeos\Admin\JQAdm\Basket\Standard( $this->context );
		$this->object = new \Aimeos\Admin\JQAdm\Common\Decorator\Page( $this->object, $this->context );
		$this->object->setAimeos( \TestHelper::getAimeos() );
		$this->object->setView( $this->view );
	}


	protected function tearDown() : void
	{
		unset( $this->object, $this->view, $this->context );
	}


	public function testCopy()
	{
		$param = ['site' => 'unittest', 'id' => $this->getBasketId()];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->copy();

		$this->assertStringContainsString( 'unittest name', $result );
	}


	public function testCopyException()
	{
		$object = $this->getClientMock( 'getSubClients' );

		$object->expects( $this->once() )->method( 'getSubClients' )
			->will( $this->throwException( new \RuntimeException() ) );

		$object->copy();
	}


	public function testDelete()
	{
		$this->assertNull( $this->getClientMock( ['redirect'], false )->delete() );
	}


	public function testDeleteException()
	{
		$object = $this->getClientMock( ['getSubClients', 'search'] );

		$object->expects( $this->once() )->method( 'getSubClients' )
			->will( $this->throwException( new \RuntimeException() ) );
		$object->expects( $this->once() )->method( 'search' );

		$object->delete();
	}


	public function testGet()
	{
		$param = ['site' => 'unittest', 'id' => $this->getBasketId()];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->get();

		$this->assertStringContainsString( 'unittest name', $result );
	}


	public function testGetAddressTypeEscaped()
	{
		$orderManager = \Aimeos\MShop::create( $this->context, 'order' );
		$address = $orderManager->createAddress()->setLastname( 'test' );
		$order = $orderManager->create()
			->addAddress( clone $address, "x||[].at.constructor('alert(1)')()" )
			->addAddress( clone $address, '${alert(1)}' );

		$item = \Aimeos\MShop::create( $this->context, 'basket' )->create()->setId( 'test' )->setItem( $order );

		$mock = $this->getMockBuilder( \Aimeos\MShop\Basket\Manager\Standard::class )
			->setConstructorArgs( [$this->context] )
			->onlyMethods( ['get'] )
			->getMock();

		$mock->expects( $this->once() )->method( 'get' )->willReturn( $item );

		$param = ['site' => 'unittest', 'id' => 'test'];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		\Aimeos\MShop::inject( \Aimeos\MShop\Basket\Manager\Standard::class, $mock );

		try {
			$result = $this->object->get();
		} finally {
			\Aimeos\MShop::inject( \Aimeos\MShop\Basket\Manager\Standard::class, null );
		}

		$this->assertStringContainsString( 'item?.address?.[`x||[].at.constructor(&apos;alert(1)&apos;)()`]', $result );
		$this->assertStringNotContainsString( 'item?.address?.x||', $result );
		$this->assertStringContainsString( 'item?.address?.[`\${alert(1)}`]', $result );
		$this->assertStringContainsString( 'item[address][\${alert(1)}][idx]', $result );
		$this->assertStringNotContainsString( '[`${alert', $result );
		$this->assertStringNotContainsString( '][${alert', $result );
	}


	public function testGetException()
	{
		$object = $this->getClientMock( 'getSubClients' );

		$object->expects( $this->once() )->method( 'getSubClients' )
			->will( $this->throwException( new \RuntimeException() ) );

		$object->get();
	}


	public function testSearch()
	{
		$param = array(
			'site' => 'unittest', 'locale' => 'de',
			'filter' => array(
				'key' => array( 0 => 'basket.name' ),
				'op' => array( 0 => '=~' ),
				'val' => array( 0 => 'unittest' ),
			),
			'sort' => array( 'basket.ctime' ),
		);
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->search();

		$this->assertStringContainsString( 'unittest', $result );
	}


	public function testSearchException()
	{
		$object = $this->getClientMock( 'initCriteria' );

		$object->expects( $this->once() )->method( 'initCriteria' )
			->will( $this->throwException( new \RuntimeException() ) );

		$object->search();
	}


	public function testGetSubClientInvalid()
	{
		$this->expectException( \LogicException::class );
		$this->object->getSubClient( '$unknown$' );
	}


	public function testGetSubClientUnknown()
	{
		$this->expectException( \LogicException::class );
		$this->object->getSubClient( 'unknown' );
	}


	public function getClientMock( $methods, $real = true )
	{
		$object = $this->getMockBuilder( \Aimeos\Admin\JQAdm\Basket\Standard::class )
			->setConstructorArgs( array( $this->context, \TestHelper::getTemplatePaths() ) )
			->onlyMethods( (array) $methods )
			->getMock();

		$object->setAimeos( \TestHelper::getAimeos() );
		$object->setView( $this->getViewNoRender( $real ) );

		return $object;
	}


	protected function getViewNoRender( $real = true )
	{
		$view = $this->getMockBuilder( \Aimeos\Base\View\Standard::class )
			->setConstructorArgs( array( [] ) )
			->onlyMethods( array( 'render' ) )
			->getMock();

		$view->method( 'render' )->willReturn( '' );

		$param = ['site' => 'unittest', 'id' => $real ? $this->getBasketId() : -1];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $view, $param );
		$view->addHelper( 'param', $helper );

		$helper = new \Aimeos\Base\View\Helper\Config\Standard( $view, $this->context->config() );
		$view->addHelper( 'config', $helper );

		$helper = new \Aimeos\Base\View\Helper\Access\Standard( $view, [] );
		$view->addHelper( 'access', $helper );

		return $view;
	}


	protected function getBasketId( $name = 'unittest name' )
	{
		$manager = \Aimeos\MShop::create( $this->context, 'basket' );
		$search = $manager->filter()->add( 'basket.name', '==', $name )->slice( 0, 1 );

		return $manager->search( $search )
			->first( new \Exception( sprintf( 'No basket item found for name "%1$s"', $name ) ) )
			->getId();
	}
}
