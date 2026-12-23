<?php

/**
 * @license LGPLv3, http://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2020-2026
 */


namespace Aimeos\Admin\JQAdm\Review;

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
		$this->view ->access( ['super', 'admin', 'test'] );

		$this->context = \TestHelper::context();

		$this->object = new \Aimeos\Admin\JQAdm\Review\Standard( $this->context );
		$this->object = new \Aimeos\Admin\JQAdm\Common\Decorator\Page( $this->object, $this->context );
		$this->object->setAimeos( \TestHelper::getAimeos() );
		$this->object->setView( $this->view );
	}


	protected function tearDown() : void
	{
		unset( $this->object, $this->view, $this->context );
	}


	public function testBatch()
	{
		$param = array(
			'site' => 'unittest',
			'item' => array(
				'review.status' => -1,
			),
			'id' => [-1, -2]
		);

		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->batch();

		$this->assertEmpty( $this->view->get( 'errors' ) );
		$this->assertNull( $result );
	}


	public function testBatchStatusOnly()
	{
		$manager = \Aimeos\MShop::create( $this->context, 'review' );
		$item = $this->getItem();

		$param = [
			'site' => 'unittest',
			'id' => [$item->getId()],
			'item' => [
				'review.status' => -1,
				'review.rating' => 5,
				'review.comment' => 'forged',
				'review.customerid' => '-1',
				'review.refid' => '-1',
			],
		];

		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$this->object->batch();

		$saved = $manager->get( $item->getId() );
		$status = $saved->getStatus();
		$manager->save( $saved->setStatus( $item->getStatus() ) );

		$this->assertEquals( -1, $status );
		$this->assertEquals( $item->getRating(), $saved->getRating() );
		$this->assertEquals( $item->getComment(), $saved->getComment() );
		$this->assertEquals( $item->getCustomerId(), $saved->getCustomerId() );
		$this->assertEquals( $item->getRefId(), $saved->getRefId() );
	}


	public function testBatchEmptyStatus()
	{
		$item = $this->getItem();

		$param = ['site' => 'unittest', 'id' => [$item->getId()], 'item' => ['review.status' => '']];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$this->object->batch();

		$saved = \Aimeos\MShop::create( $this->context, 'review' )->get( $item->getId() );
		$this->assertEquals( $item->getStatus(), $saved->getStatus() );
	}


	public function testBatchEditor()
	{
		$item = $this->getItem();

		$param = ['site' => 'unittest', 'id' => [$item->getId()], 'item' => ['review.status' => -1, 'review.rating' => 5]];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );
		$this->view->addHelper( 'access', new \Aimeos\Base\View\Helper\Access\Standard( $this->view, ['editor'] ) );

		$this->object->batch();

		$saved = \Aimeos\MShop::create( $this->context, 'review' )->get( $item->getId() );
		$this->assertEquals( $item->getStatus(), $saved->getStatus() );
		$this->assertEquals( $item->getRating(), $saved->getRating() );
	}


	public function testDelete()
	{
		$this->assertEmpty( $this->getClientMock( ['redirect'], false )->delete() );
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
		$param = ['site' => 'unittest', 'id' => $this->getItem()->getId()];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->get();

		$this->assertStringContainsString( 'an test@example.com comment', $result );
	}


	public function testGetException()
	{
		$object = $this->getClientMock( 'getSubClients' );

		$object->expects( $this->once() )->method( 'getSubClients' )
			->will( $this->throwException( new \RuntimeException() ) );

		$object->get();
	}


	public function testSave()
	{
		$manager = \Aimeos\MShop::create( $this->context, 'review' );
		$item = $manager->save( $manager->create()->setDomain( 'product' )->setRefId( '-1' ) );

		$param = array(
			'site' => 'unittest',
			'item' => array(
				'review.id' => $item->getId(),
				'review.name' => 'test name',
				'review.response' => 'test response',
				'review.status' => '-2',
			),
		);

		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->save();

		$manager->delete( $item );

		$this->assertEmpty( $this->view->get( 'errors' ) );

		$this->assertNull( $result );
	}


	public function testSaveException()
	{
		$object = $this->getClientMock( 'fromArray' );

		$object->expects( $this->once() )->method( 'fromArray' )
			->will( $this->throwException( new \RuntimeException() ) );

		$object->save();
	}


	public function testSearch()
	{
		$param = array(
			'site' => 'unittest', 'locale' => 'de',
			'filter' => array(
				'key' => array( 0 => 'review.rating' ),
				'op' => array( 0 => '==' ),
				'val' => array( 0 => '4' ),
			),
			'sort' => array( '-review.ctime', '-review.id' ),
		);
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $this->view, $param );
		$this->view->addHelper( 'param', $helper );

		$result = $this->object->search();

		$this->assertStringContainsString( '>an test@example.com comment<', $result );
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
		$object = $this->getMockBuilder( \Aimeos\Admin\JQAdm\Review\Standard::class )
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
			->setConstructorArgs( [[]] )
			->onlyMethods( ['render'] )
			->getMock();

		$view->method( 'render' )->willReturn( '' );

		$param = ['site' => 'unittest', 'id' => $real ? $this->getItem()->getId() : -1];
		$helper = new \Aimeos\Base\View\Helper\Param\Standard( $view, $param );
		$view->addHelper( 'param', $helper );

		$helper = new \Aimeos\Base\View\Helper\Config\Standard( $view, $this->context->config() );
		$view->addHelper( 'config', $helper );

		$helper = new \Aimeos\Base\View\Helper\Access\Standard( $view, ['admin'] );
		$view->addHelper( 'access', $helper );

		return $view;
	}


	protected function getItem( $rating = 0 )
	{
		$manager = \Aimeos\MShop::create( $this->context, 'review' );
		$filter = $manager->filter()->add( ['review.rating' => $rating] )->slice( 0, 1 );

		return $manager->search( $filter )->first( new \Exception( sprintf( 'No review with rating "%1$d" found', $rating ) ) );
	}
}
