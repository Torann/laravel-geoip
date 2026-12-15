<?php

namespace Torann\GeoIP\Services;

use Exception;
use Illuminate\Support\Arr;
use Torann\GeoIP\Support\HttpClient;

/**
 * Class IP2LocationIo
 *
 * @package Torann\GeoIP\Services
 */
class IP2LocationIo extends AbstractService
{
    /**
     * Http client instance.
     *
     * @var HttpClient
     */
    protected $client;

    /**
     * The "booting" method of the service.
     *
     * @return void
     */
    public function boot()
    {
        $query = [
            'format' => 'json',
        ];

        // The API also works without a key
        if ($this->config('key')) {
            $query['key'] = $this->config('key');
        }

        $this->client = new HttpClient([
            'base_uri' => 'https://api.ip2location.io/',
            'headers' => [
                'Accept: application/json',
            ],
            'query' => $query,
        ]);
    }

    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function locate($ip)
    {
        // Get data from client
        $data = $this->client->get('', [
            'ip' => $ip,
        ]);

        // Verify server response
        if ($this->client->getErrors() !== null || empty($data[0])) {
            throw new Exception('Request failed (' . $this->client->getErrors() . ')');
        }

        $json = json_decode($data[0], true);

        // Verify API response
        if (! is_array($json) || isset($json['error'])) {
            throw new Exception('Request failed (' . Arr::get($json, 'error.error_message', 'Invalid response') . ')');
        }

        return $this->hydrate([
            'ip' => $ip,
            'iso_code' => Arr::get($json, 'country_code'),
            'country' => Arr::get($json, 'country_name'),
            'city' => Arr::get($json, 'city_name'),
            'state' => Arr::get($json, 'region.code'),
            'state_name' => Arr::get($json, 'region_name'),
            'postal_code' => Arr::get($json, 'zip_code'),
            'lat' => Arr::get($json, 'latitude'),
            'lon' => Arr::get($json, 'longitude'),
            'timezone' => Arr::get($json, 'time_zone_info.olson', Arr::get($json, 'time_zone')),
            'continent' => Arr::get($json, 'continent.code'),
        ]);
    }
}
