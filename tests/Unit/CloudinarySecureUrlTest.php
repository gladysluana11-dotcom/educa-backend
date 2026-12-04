<?php

namespace Tests\Unit;

use App\Rules\CloudinarySecureUrl;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CloudinarySecureUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cloudinary.cloud_name' => 'school-cloud']);
    }

    public function test_accepts_https_asset_urls_from_the_configured_cloud(): void
    {
        $validator = Validator::make(
            ['url' => 'https://res.cloudinary.com/school-cloud/image/upload/student.jpg'],
            ['url' => [new CloudinarySecureUrl]],
        );

        $this->assertTrue($validator->passes());
    }

    public function test_rejects_urls_that_are_not_secure_assets_from_the_configured_cloud(): void
    {
        foreach ([
            'http://res.cloudinary.com/school-cloud/image/upload/student.jpg',
            'https://res.cloudinary.com/other-cloud/image/upload/student.jpg',
            'https://example.com/school-cloud/image/upload/student.jpg',
            'https://res.cloudinary.com:443/school-cloud/image/upload/student.jpg',
            'https://user@res.cloudinary.com/school-cloud/image/upload/student.jpg',
            'https://res.cloudinary.com/school-cloud',
        ] as $url) {
            $validator = Validator::make(['url' => $url], ['url' => [new CloudinarySecureUrl]]);
            $this->assertFalse($validator->passes(), $url);
        }
    }

    public function test_comprobante_is_required_only_for_the_specified_payment_methods(): void
    {
        $rules = ['comprobante_url' => ['nullable', 'required_if:medio,yape,transferencia,deposito', new CloudinarySecureUrl]];

        $required = Validator::make(
            ['medio' => 'yape', 'comprobante_url' => null],
            $rules,
        );
        $optional = Validator::make(
            ['medio' => 'efectivo', 'comprobante_url' => null],
            $rules,
        );

        $this->assertFalse($required->passes());
        $this->assertTrue($optional->passes());
    }
}
