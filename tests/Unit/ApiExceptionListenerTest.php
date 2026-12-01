<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Zan\DoctrineRestBundle\Exception\ApiException;
use Zan\DoctrineRestBundle\Listener\ApiExceptionListener;
use Zan\DoctrineRestBundle\Response\ApiErrorResponse;

final class ApiExceptionListenerTest extends TestCase
{
    public function testApiExceptionProducesThePublicErrorContract(): void
    {
        $event = $this->event(new ApiException('Denied', 'example.denied'));
        (new ApiExceptionListener())->onKernelException($event);
        self::assertSame(500, $event->getResponse()->getStatusCode());
        self::assertSame([
            'success' => false, 'errorMessage' => 'Denied', 'detail' => 'Denied', 'errorCode' => 'example.denied',
        ], json_decode($event->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testUnrelatedExceptionIsLeftForOtherListeners(): void
    {
        $event = $this->event(new \RuntimeException('unrelated'));
        (new ApiExceptionListener())->onKernelException($event);
        self::assertFalse($event->hasResponse());
    }

    public function testExplicitErrorResponsePreservesStatusAndPayload(): void
    {
        $response = new ApiErrorResponse('example.denied', 'Denied', 403);
        self::assertSame(403, $response->getStatusCode());
        self::assertSame(['success' => false, 'code' => 'example.denied', 'message' => 'Denied'],
            json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }

    private function event(\Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent($this->createStub(HttpKernelInterface::class), new Request(), HttpKernelInterface::MAIN_REQUEST, $exception);
    }
}
