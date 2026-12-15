<?php

namespace Torann\GeoIP\Tests\Services;

use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Torann\GeoIP\Support\HttpClient;
use Torann\GeoIP\Tests\TestCase;

class IP2LocationIoTest extends TestCase
{
    /**
     * @test
     */
    #[Test]
    public function shouldReturnValidLocation()
    {
        $service = $this->getService(json_encode([
            'ip' => '8.8.8.8',
            'country_code' => 'US',
            'country_name' => 'United States of America',
            'region_name' => 'California',
            'city_name' => 'Mountain View',
            'latitude' => 37.38605,
            'longitude' => -122.08385,
            'zip_code' => '94043',
            'time_zone' => '-08:00',
            'asn' => '15169',
            'as' => 'Google LLC',
            'is_proxy' => false,
        ]));

        $location = $service->locate('8.8.8.8');

        $this->assertInstanceOf(\Torann\GeoIP\Location::class, $location);
        $this->assertEquals('8.8.8.8', $location->ip);
        $this->assertEquals('US', $location->iso_code);
        $this->assertEquals('United States of America', $location->country);
        $this->assertEquals('Mountain View', $location->city);
        $this->assertEquals('California', $location->state_name);
        $this->assertEquals('94043', $location->postal_code);
        $this->assertEquals(37.38605, $location->lat);
        $this->assertEquals(-122.08385, $location->lon);
        $this->assertEquals('-08:00', $location->timezone);
        $this->assertNull($location->state);
        $this->assertNull($location->continent);
        $this->assertEquals(false, $location->default);
    }

    /**
     * @test
     */
    #[Test]
    public function shouldUseOptionalFieldsWhenAvailable()
    {
        $service = $this->getService(json_encode([
            'ip' => '8.8.8.8',
            'country_code' => 'US',
            'country_name' => 'United States of America',
            'region_name' => 'California',
            'city_name' => 'Mountain View',
            'time_zone' => '-08:00',
            'region' => ['name' => 'California', 'code' => 'US-CA'],
            'continent' => ['name' => 'North America', 'code' => 'NA'],
            'time_zone_info' => ['olson' => 'America/Los_Angeles'],
        ]));

        $location = $service->locate('8.8.8.8');

        $this->assertEquals('US-CA', $location->state);
        $this->assertEquals('NA', $location->continent);
        $this->assertEquals('America/Los_Angeles', $location->timezone);
    }

    /**
     * @test
     */
    #[Test]
    public function shouldThrowOnFailedRequest()
    {
        $service = $this->getService(null, 'Could not resolve host');

        $this->expectException(\Exception::class);

        $service->locate('8.8.8.8');
    }

    /**
     * @test
     */
    #[Test]
    public function shouldThrowOnApiError()
    {
        $service = $this->getService(json_encode([
            'error' => [
                'error_code' => 10001,
                'error_message' => 'Invalid IP address.',
            ],
        ]));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Request failed (Invalid IP address.)');

        $service->locate('8.8.8.8');
    }

    /**
     * @test
     */
    #[Test]
    public function shouldWorkWithoutKey()
    {
        $config = $this->getConfig()['services']['ip2location'];
        $config['key'] = null;

        $service = new $config['class']($config);

        $query = $this->getClientQuery($service);

        $this->assertArrayNotHasKey('key', $query);
        $this->assertEquals('json', $query['format']);
    }

    /**
     * @test
     */
    #[Test]
    public function shouldSendKeyWhenConfigured()
    {
        $config = $this->getConfig()['services']['ip2location'];
        $config['key'] = 'test-key';

        $service = new $config['class']($config);

        $this->assertEquals('test-key', $this->getClientQuery($service)['key']);
    }

    protected function getService($body, $error = null)
    {
        $config = $this->getConfig()['services']['ip2location'];

        $service = new $config['class']($config);

        $client = Mockery::mock(HttpClient::class);
        $client->shouldReceive('get')->with('', ['ip' => '8.8.8.8'])->andReturn([$body, []]);
        $client->shouldReceive('getErrors')->andReturn($error);

        $property = new \ReflectionProperty($service, 'client');
        $property->setAccessible(true);
        $property->setValue($service, $client);

        return $service;
    }

    protected function getClientQuery($service)
    {
        $property = new \ReflectionProperty($service, 'client');
        $property->setAccessible(true);

        $config = new \ReflectionProperty(HttpClient::class, 'config');
        $config->setAccessible(true);

        return $config->getValue($property->getValue($service))['query'];
    }
}
