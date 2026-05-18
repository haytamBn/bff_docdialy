<?php

namespace App\Services\Cabinet;

use App\Models\Central\Cabinet;
use App\Services\Service;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenant;


class Create extends Service
{


    private $cabinet;
    private $recordDNS;
    private $tenant_id;
    private $domain;

    public function __construct(Request $request)
    {

        parent::__construct($request);
    }


    /**
     *
     * Create Cabinet in Database
     * Create DNS Record for cabinet in Cloudflare
     * Create tenant
     *
     */
    public function execute()
    {
        if ($this->createDNSRecord() && $this->createTenant()) {
            $this->update_result(
                true,
                [
                    'cabinet' => $this->cabinet
                ]
            );
        } else {
            $this->update_result(
                false
            );
        }
        return parent::execute();
    }

    private function createDNSRecord()
    {

        $client = new Client();
        $uri = str_replace('{ZONE_ID}', env('ZONE_ID'), env('URI_CLOUDFLARE'));
        $body = [
            'type' => 'A',
            'name' => $this->request->domain,
            'content' => env('IP_VPS'),
            'ttl' => 1,
            'proxied' => true
        ];
        $header = [
            'X-Auth-Email' => env('X_AUTH_EMAIL_CLOUDFLARE'),
            'X-Auth-Key' => env('X_AUTH_KEY_CLOUDFLARE'),
            'Content-Type' => 'application/json'
        ];


        if (env('APP_ENV') !== 'local') {
            $response = $client->post($uri,
                [
                    'headers' => $header,
                    'json' => $body,
                    'http_errors' => false
                ]);
            $response = json_decode($response->getBody(), true);
            if ($response) {
                $this->recordDNS = $response['result'];
                $this->update_result($response['success'], [],
                    [
                        'createDNSRecord' => $response['errors']
                    ]);
                return $response['success'];
            }
            return false;
        } else {
            return true;
        }

    }

    /**
     * @param bool $success
     * @param array $data
     * @param array $errors
     */
    private function update_result(bool $success, array $data = [], array $errors = [])
    {
        $this->result['success'] = $success;
        $this->result['data'] = array_merge($this->result['data'], $data);
        $this->result['errors'] = array_merge($this->result['errors'], $errors);
    }

    private function createTenant()
    {

        $domains = $this->request->domain;
        $tenant = Tenant::new()
            ->withDomains($domains)
            ->withData([
                'plan' => 'free',
                'email' => $this->request->email
            ])
            ->save();
        if ($tenant) {

            if ($this->recordDNS) {
                $tenant->put('dns_record_id', $this->recordDNS['id']);
                $tenant->put('content', $this->recordDNS['content']);
                $tenant->put('created_on', $this->recordDNS['created_on']);
                $tenant->put('modified_on', $this->recordDNS['modified_on']);
                $tenant->put('zone_id', env('ZONE_ID'));
            }
            $this->update_result(true, [], []);
            $this->tenant_id = $tenant->id;
            $tenant_domains = $tenant->domains;
            $this->domain = $tenant_domains[0];
            if (env('DUMMY_DATA')) {
                $cabinet = Cabinet::firstWhere('tenant_id', $tenant->id);
                $cabinet->update($this->request->all());
            } else {
                $cabinet = new Cabinet($this->request->all());
                $cabinet->tenant_id = $tenant->id;
                $cabinet->domain = $tenant_domains[0];
            }

            $cabinet->save();
            $this->cabinet = $cabinet;
            return true;
        } else {
            $this->update_result(false, [], [
                'createTenant' => 'can\'t create tenant'
            ]);
            return false;
        }
    }

    private function createCabinet()
    {
        $this->cabinet->tenant_id = $this->tenant_id;
        $this->cabinet->domain = $this->domain;
        return $this->cabinet->save();
    }
}
