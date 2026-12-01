<?php

namespace PlacetoPay\PlacetoPaySdk\Traits;

use GuzzleHttp\Exception\BadResponseException;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayServiceException;
use PlacetoPay\PlacetoPaySdk\Helpers\Settings;
use Throwable;

/**
 * Sends an authenticated JSON request to the service and decodes its response.
 *
 * @property-read Settings $settings
 */
trait SendsRequests
{
    protected function makeRequest(string $url, array $arguments, ?string $algorithm = null): array
    {
        try {
            $data = [...$arguments, 'auth' => $this->settings->authentication($algorithm)->asArray()];

            $this->settings->logger()->debug('REQUEST', $data);

            $response = $this->settings->client()->post($url, [
                'json' => $data,
                'headers' => $this->settings->headers(),
            ]);
            $statusCode = $response->getStatusCode();
            $result = $response->getBody()->getContents();

            $this->settings->logger()->debug('RESPONSE', [
                'result' => $result,
            ]);
        } catch (BadResponseException $exception) {
            $statusCode = $exception->getResponse()->getStatusCode();
            $result = $exception->getResponse()->getBody()->getContents();
            $this->settings->logger()->warning('BAD_RESPONSE', [
                'class' => $exception::class,
                'result' => $result,
            ]);
        } catch (Throwable $exception) {
            $this->settings->logger()->warning('EXCEPTION_RESPONSE', [
                'exception' => PlacetoPayException::readException($exception),
            ]);
            throw PlacetoPayServiceException::fromServiceException($exception);
        }

        $decoded = json_decode($result, true);

        if (!is_array($decoded)) {
            throw PlacetoPayServiceException::forInvalidResponse($statusCode, json_last_error_msg(), $result);
        }

        return $decoded;
    }
}
