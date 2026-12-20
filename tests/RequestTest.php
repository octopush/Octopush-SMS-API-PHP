<?php

declare(strict_types=1);

namespace Octopush\Tests;

use Octopush\Constant\TypeEnum;
use Octopush\Request\SmsCampaign\SendSmsCampaignRequest;
use Octopush\Request\VocalCampaign\SendVocalCampaignRequest;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testVocalCampaignSupportsTheSimulationMode(): void
    {
        $request = new SendVocalCampaignRequest();
        $request->setRecipients([['phone_number' => '+33600000000']]);
        $request->setText('Hello');
        $request->setType(TypeEnum::VOCAL_SMS);

        self::assertFalse($request->getSimulationMode());
        self::assertNull($request->getQueryArray()['json']['simulation_mode']);

        $request->setSimulationMode(true);

        self::assertTrue($request->getSimulationMode());
        self::assertTrue($request->getQueryArray()['json']['simulation_mode']);
    }

    public function testSmsCampaignSimulationModeDefaultsToFalse(): void
    {
        $request = new SendSmsCampaignRequest();

        self::assertFalse($request->getSimulationMode());

        $request->setSimulationMode(true);

        self::assertTrue($request->getQueryArray()['json']['simulation_mode']);
    }
}
