<?php

namespace Tests\Unit\Mocks;

use TheFeed\Service\FileMovingServiceInterface;

class FileMovingServiceMock implements FileMovingServiceInterface
{
    private static string $ASSETS_FOLDER = __DIR__."/../../assets/";

    public function moveFile($fileName, $pathDestination)
    {
        copy(self::$ASSETS_FOLDER.$fileName, $pathDestination);
    }
}