<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Mocks;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Enums\StatusType;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectRequest;
use Psr\Http\Message\RequestInterface;

class RestCarrierMock
{
    public const TRAN_KEY = 'kXf6FDYdQTH4dhwWs3Ue';

    protected static ?self $_instance = null;

    protected RequestInterface $request;

    protected array $parameters = [];
    protected array $headers = [];

    private function __construct()
    {
    }

    public function response($code, $body, $headers = [], $reason = null)
    {
        if (is_array($body)) {
            $body = json_encode($body);
        }

        $headers = array_replace([
            'Content-Type' => 'application/json',
        ], $headers);

        return new FulfilledPromise(
            new Response($code, $headers, $body, '1.1', $reason)
        );
    }

    public function __invoke(RequestInterface $request, array $options)
    {
        $this->request = $request;

        $this->parameters = json_decode($request->getBody()->getContents(), true);
        $this->headers = $request->getHeaders();

        try {
            $this->handleAuthentication($request->getUri()->getPath());
        } catch (Exception $e) {
            return $this->response(401, ['status' => Status::quick(StatusType::FAILED, '401', $e->getMessage())->toArray()]);
        }

        $path = $request->getUri()->getPath();
        switch ($path) {
            case '/api/session':
                return $this->createSession();
            case '/api/transaction':
                return $this->transaction();
            case '/api/collect':
                return $this->collect();
            case '/api/instrument/invalidate':
                return $this->invalidateToken();
            case '/api/gateway/information':
                return $this->instrumentInformation();
            case '/api/gateway/token':
                return $this->tokenInformation();
            case '/gateway/information':
                return $this->gatewayInformation();
            case '/gateway/interests':
                return $this->gatewayInterests();
            case '/gateway/process':
                return $this->gatewayProcess();
            case '/gateway/query':
                return $this->gatewayQuery();
            case '/gateway/search':
                return $this->gatewaySearch();
            case '/gateway/transaction':
                return $this->gatewayTransaction();
            case '/gateway/tokenize':
                return $this->gatewayTokenize();
            case '/gateway/invalidate':
                return $this->gatewayInvalidate();
            default:
                if (preg_match('/api\/session\/(\d+)\/cancel/', $path, $matches)) {
                    return $this->cancelSession($matches[1]);
                }
                if (preg_match('/api\/session\/(\d+)/', $path, $matches)) {
                    return $this->query($matches[1]);
                }
                throw new Exception('No path mocked ' . $path);
        }
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function parameters(): array
    {
        return $this->parameters;
    }

    public static function instance(): self
    {
        if (!self::$_instance) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    public static function client(): Client
    {
        return new Client([
            'handler' => HandlerStack::create(self::instance()),
        ]);
    }

    private function createSession(): FulfilledPromise
    {
        $request = RedirectRequest::fromArray($this->parameters());

        $requestId = time();
        if (preg_match('/_(\d+)$/', $request->reference(), $matches)) {
            $requestId = $matches[1];
        }

        if ($request->reference() == 'MAKE_EXCEPTION') {
            throw new ConnectException('Some kind of problem occurred', $this->request);
        }

        return $this->response(200, [
            'status' => Status::quick(StatusType::OK, '00', 'La petición se ha creado exitosamente')->toArray(),
            'requestId' => $requestId,
            'processUrl' => 'https://' . $this->request->getUri()->getHost() . '/session/' . $requestId . '/' . sha1($requestId),
        ]);
    }

    private function collect(): FulfilledPromise
    {
        $request = RedirectRequest::fromArray($this->parameters());

        $requestId = time();
        if (preg_match('/_(\d+)$/', $request->reference(), $matches)) {
            $requestId = $matches[1];
        }

        switch ($request->reference()) {
            case 'PENDING':
                return $this->response(200, json_decode('{"requestId": ' . $requestId . ',"status": {"status": "PENDING","reason": "PT","message": "La petición se encuentra pendiente","date": "2021-09-14T21:40:39-05:00"},"request": {"locale": "es_CO","payer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"payment": {"reference": "800166551","description": "Pago en micrositio","amount": {"currency": "COP","total": 3809000},"allowPartial": false,"subscribe": false},"returnUrl": "https://checkout-test.placetopay.com/home","ipAddress": "181.58.38.54","userAgent": "PostmanRuntime/7.28.4","expiration": "2021-09-14T22:10:38-05:00"},"payment": null,"subscription": null}', true));
            default:
                return $this->response(200, json_decode('{"requestId": ' . $requestId . ',"status": {"status": "APPROVED","reason": "00","message": "La petición ha sido aprobada exitosamente","date": "2021-09-14T22:18:36-05:00"},"request": {"locale": "es_CO","payer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"payment": {"reference": "800166551","description": "Pago en micrositio","amount": {"currency": "COP","total": 3809000},"allowPartial": false,"subscribe": false},"returnUrl": "https://checkout-test.placetopay.com/home","ipAddress": "181.58.38.54","userAgent": "PostmanRuntime/7.28.4","expiration": "2021-09-14T22:48:35-05:00"},"payment": [{"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-14T22:18:35-05:00"},"internalReference": 1519104649,"paymentMethod": "visa","paymentMethodName": "Visa","issuerName": "JPMORGAN CHASE BANK, N.A.","amount": {"from": {"currency": "COP","total": 3809000},"to": {"currency": "COP","total": 3809000},"factor": 1},"authorization": "000000","reference": "800166551","receipt": 99975915,"franchise": "CR_VS","refunded": false,"processorFields": [{"keyword": "merchantCode","value": "011271442","displayOn": "none"},{"keyword": "terminalNumber","value": "00057742","displayOn": "none"},{"keyword": "bin","value": "411111","displayOn": "none"},{"keyword": "expiration","value": "1123","displayOn": "none"},{"keyword": "installments","value": 3,"displayOn": "none"},{"keyword": "lastDigits","value": "****1111","displayOn": "none"}]}],"subscription": null}', true));
        }
    }

    public function query($requestId): FulfilledPromise
    {
        switch ($requestId) {
            case 10008:
                $response = '{"requestId": 10008,"status": {"status": "APPROVED","reason": "00","message": "La petición ha sido aprobada exitosamente","date": "2021-09-14T19:57:23-05:00"},"request": {"locale": "es_CO","buyer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"payer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"payment": {"reference": "800166551","description": "Pago en micrositio","amount": {"currency": "COP","total": 3809000},"allowPartial": true,"subscribe": false},"fields": [{"keyword": "_processUrl_","value": "https://checkout-test.placetopay.com/session/1847214/3c8d4117e08c5970291c79dfa8d4237a","displayOn": "none"}],"returnUrl": "https://dnetix.co/ping/test","ipAddress": "186.84.220.137","userAgent": "Mozilla/5.0 (iPhone; CPU iPhone OS 14_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.1 Mobile/15E148 Safari/604.1","expiration": "2021-10-19T17:05:23-05:00"},"payment": [{"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-14T19:57:09-05:00"},"internalReference": 1519097768,"paymentMethod": "master","paymentMethodName": "Master","issuerName": "Banco del Pacifico, S.A.","amount": {"from": {"currency": "COP","total": 2009000},"to": {"currency": "COP","total": 2009000},"factor": 1},"authorization": "999999","reference": "800166551","receipt": 67429,"franchise": "RM_MC","refunded": false,"processorFields": [{"keyword": "merchantCode","value": "0010203040","displayOn": "none"},{"keyword": "terminalNumber","value": "ESB11134","displayOn": "none"},{"keyword": "bin","value": "518030","displayOn": "none"},{"keyword": "expiration","value": "0125","displayOn": "none"},{"keyword": "installments","value": 4,"displayOn": "none"},{"keyword": "lastDigits","value": "0005","displayOn": "none"}]},{"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-14T19:56:25-05:00"},"internalReference": 1519097729,"paymentMethod": "visa","paymentMethodName": "Visa","issuerName": "JPMORGAN CHASE BANK, N.A.","amount": {"from": {"currency": "COP","total": 800000},"to": {"currency": "COP","total": 800000},"factor": 1},"authorization": "000000","reference": "800166551","receipt": 99967385,"franchise": "CR_VS","refunded": false,"processorFields": [{"keyword": "merchantCode","value": "011271442","displayOn": "none"},{"keyword": "terminalNumber","value": "00057742","displayOn": "none"},{"keyword": "bin","value": "411111","displayOn": "none"},{"keyword": "expiration","value": "1122","displayOn": "none"},{"keyword": "installments","value": 5,"displayOn": "none"},{"keyword": "lastDigits","value": "****1111","displayOn": "none"}]},{"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-14T19:55:55-05:00"},"internalReference": 1519097680,"paymentMethod": "pse","paymentMethodName": "Cuentas débito ahorro y corriente (PSE)","issuerName": "BANCO UNION COLOMBIANO","amount": {"from": {"currency": "COP","total": "1000000.00"},"to": {"currency": "COP","total": "1000000.00"},"factor": 1},"authorization": "2408909","reference": "800166551","receipt": "1519097680","franchise": "_PSE_","refunded": false,"processorFields": [{"keyword": "merchantCode","value": "9002992280","displayOn": "none"},{"keyword": "terminalNumber","value": "001","displayOn": "none"},{"keyword": "transactionCycle","value": "6","displayOn": "none"},{"keyword": "trazabilyCode","value": "2408909","displayOn": "none"}]}],"subscription": null}';
                break;
            case 10009:
                $response = '{"requestId": 10009,"status": {"status": "APPROVED","reason": "00","message": "La petición ha sido aprobada exitosamente","date": "2021-09-14T19:16:59-05:00"},"request": {"locale": "es_CO","buyer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"payer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"subscription": {"reference": "800166551","description": "Pago en micrositio"},"returnUrl": "https://dnetix.co/ping/test","ipAddress": "186.84.220.137","userAgent": "Mozilla/5.0 (iPhone; CPU iPhone OS 14_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.1 Mobile/15E148 Safari/604.1","expiration": "2021-09-19T17:05:23-05:00"},"payment": null,"subscription": {"type": "account","status": {"status": "OK","reason": "00","message": "Account stored successfully","date": "2021-09-15T00:16:45.345048Z"},"instrument": [{"keyword": "bankCode","value": "007","displayOn": "none"},{"keyword": "bankName","value": "Bancolombia","displayOn": "none"},{"keyword": "accountType","value": "A","displayOn": "none"},{"keyword": "accountNumber","value": "00849514000","displayOn": "none"}]}}';
                break;
            case 10010:
                $response = '{"requestId": 328759,"status": {"status": "APPROVED","reason": "00","message": "La petici\u00f3n ha sido aprobada exitosamente","date": "2021-09-23T19:00:08-05:00"},"request": {"locale": "es_CO","buyer": {"document": "1040035000","documentType": "CC","name": "Nakia","surname": "Walker","email": "dnetix@yopmail.com","mobile": 3006108300},"payer": {"document": "1036949824","documentType": "CI","name": "Diego","surname": "osorio","email": "dnetix@yopmail.com","mobile": "3102903560"},"payment": {"reference": "800166551","description": "Pago en micrositio","amount": {"currency": "COP","total": 3809000},"allowPartial": true,"subscribe": false},"fields": [{"keyword": "_processUrl_","value": "https:\/\/test.placetopay.ec\/redirection\/session\/328759\/ccad4021c274a7dc3ef71f526f2b1cb5","displayOn": "none"}],"returnUrl": "https:\/\/dnetix.co\/ping\/test","ipAddress": "186.84.220.137","userAgent": "Mozilla\/5.0 (iPhone; CPU iPhone OS 14_6 like Mac OS X) AppleWebKit\/605.1.15 (KHTML, like Gecko) Version\/14.1.1 Mobile\/15E148 Safari\/604.1","expiration": "2021-10-19T17:05:23-05:00"},"payment": [{"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-23T18:59:45-05:00"},"internalReference": "230192","paymentMethod": "diners","paymentMethodName": "Diners","issuerName": "Diners","amount": {"from": {"currency": "COP","total": 3809000},"to": {"currency": "USD","total": 990.58},"factor": 0.0002600630086636913},"authorization": "999999","reference": "800166551","receipt": "230192","franchise": "ID_DN","refunded": false,"processorFields": [{"keyword": "merchantCode","value": "1065152","displayOn": "none"},{"keyword": "terminalNumber","value": "00990099","displayOn": "none"},{"keyword": "credit","value": {"code": 1,"type": "03","groupCode": "X","installments": 9},"displayOn": "none"},{"keyword": "totalAmount","value": 3809000.0,"displayOn": "none"},{"keyword": "interestAmount","value": 0,"displayOn": "none"},{"keyword": "installmentAmount","value": 423205.13,"displayOn": "none"},{"keyword": "iceAmount","value": 0,"displayOn": "none"},{"keyword": "bin","value": "365454","displayOn": "none"},{"keyword": "expiration","value": "1122","displayOn": "none"},{"keyword": "lastDigits","value": "0008","displayOn": "none"}]}],"subscription": null}';
                break;
            case 10011:
                $response = '{"requestId":10011,"status":{"status":"APPROVED","reason":"00","message":"La petición ha sido aprobada exitosamente","date":"2022-08-31T11:35:35-05:00"},"request":{"locale":"es_CO","payer":{"document":"1040035001","documentType":"CC","name":"John","surname":"Doe","email":"nuevojohn@doe.com","mobile":"3123123123"},"payment":{"reference":"test_modifiers","description":"test modifiers","amount":{"currency":"COP","total":199000},"allowPartial":false,"subscribe":false,"fields":[{"keyword":"_test_field_","value":"_test_field_value_","displayOn":"payment"}],"modifiers":[{"type":"FEDERAL_GOVERNMENT","code":17934,"additional":{"invoice":"123345"}}]},"fields":[{"keyword":"_processUrl_","value":"https://redirection.loc/session/18/334b9c19b48e4eff27e33a63f57dbeb9","displayOn":"none"}],"returnUrl":"https://mysite.com/response/32120","ipAddress":"127.0.0.1","userAgent":"PlacetoPay Sandbox","expiration":"2022-08-31T16:40:57.497Z"},"payment":[{"amount":{"to":{"total":189050,"currency":"COP"},"from":{"total":189050,"currency":"COP"},"factor":1},"status":{"date":"2022-08-31T11:35:25-05:00","reason":"00","status":"APPROVED","message":"Aprobada"},"receipt":"99963725","discount":{"base":199000,"code":"17934","type":"FEDERAL_GOVERNMENT","amount":9950,"percent":"5.0000"},"refunded":false,"franchise":"CR_VS","reference":"_test wallet","issuerName":"JPMORGAN CHASE BANK, N.A.","authorization":"000000","paymentMethod":"visa","processorFields":[{"value":"012988341","keyword":"merchantCode","displayOn":"none"},{"value":"00022645","keyword":"terminalNumber","displayOn":"none"},{"value":"411111","keyword":"bin","displayOn":"none"},{"value":"1229","keyword":"expiration","displayOn":"none"},{"value":1,"keyword":"installments","displayOn":"none"},{"value":"1111","keyword":"lastDigits","displayOn":"none"},{"value":"063136255e58a117379fddeb889f8229","keyword":"id","displayOn":"none"},{"value":"00","keyword":"b24","displayOn":"none"}],"internalReference":370581,"paymentMethodName":"Visa"}],"subscription":null}';
                break;
            default:
                $response = '{"status":{"status":"FAILED","reason":0,"message":"No existe la sesi\u00f3n que busca","date":"' . date('c') . '"}}';
        }

        return $this->response(200, json_decode($response, true));
    }

    public function transaction(): FulfilledPromise
    {
        $action = $this->parameters()['action'] ?? null;

        return match ($action) {
            'reverse' => $this->reverse(),
            'checkout', 'reauthorization', 'confirm' => $this->transactionAction(),
            'cancel' => $this->cancelTransaction(),
            default => throw new Exception('No transaction action mocked ' . $action),
        };
    }

    private function transactionAction(): FulfilledPromise
    {
        $internalReference = $this->parameters()['internalReference'];

        if ($internalReference === 404) {
            return $this->response(400, ['status' => Status::quick(StatusType::FAILED, 'request_not_valid', 'No existe la transacción que busca', '2025-01-21T21:20:07-05:00')->toArray()]);
        }

        $amount = $this->parameters()['amount'] ?? ['currency' => 'USD', 'total' => 500];

        return $this->response(200, [
            'status' => Status::quick(StatusType::APPROVED, '00', 'Aprobada', '2021-11-30T09:36:00-05:00')->toArray(),
            'payment' => [
                'status' => Status::quick(StatusType::APPROVED, '00', 'Aprobada', '2021-11-30T09:35:59-05:00')->toArray(),
                'internalReference' => $internalReference + 1,
                'paymentMethod' => 'visa',
                'paymentMethodName' => 'Visa',
                'issuerName' => 'JPMORGAN CHASE BANK, N.A.',
                'amount' => ['from' => $amount, 'to' => $amount, 'factor' => 1],
                'authorization' => '550044',
                'reference' => '1122334455',
                'receipt' => '499435368733',
                'franchise' => 'PS_VS',
                'refunded' => false,
            ],
        ]);
    }

    private function cancelTransaction(): FulfilledPromise
    {
        $response = '{"status": {"status": "REJECTED","reason": "?C","message": "Cancelada por el comercio","date": "2025-01-21T21:20:07-05:00"},"payment": {"status": {"status": "REJECTED","reason": "?C","message": "Cancelada por el comercio","date": "2025-01-21T21:20:07-05:00"},"internalReference": 84,"paymentMethod": "visa","paymentMethodName": "Visa","issuerName": "JPMORGAN CHASE BANK, N.A.","amount": {"from": {"currency": "USD","total": 100},"to": {"currency": "USD","total": 100},"factor": 1},"authorization": "000000","reference": "TEST_VISA","receipt": "426882","franchise": "CR_VS","refunded": false}}';
        return $this->response(200, json_decode($response, true));
    }

    private function cancelSession($requestId): FulfilledPromise
    {
        if ($requestId != 10012) {
            return $this->response(400, ['status' => Status::quick(StatusType::FAILED, 'request_not_valid', 'No existe la sesión que busca', '2025-07-11T14:05:44-05:00')->toArray()]);
        }

        $response = '{"status": {"status": "OK","reason": "00","message": "La petición se ha procesado correctamente","date": "2025-07-11T14:05:44-05:00"},"session": {"requestId": 10012,"status": {"status": "REJECTED","reason": "MC","message": "La petición ha sido cancelada por el comercio","date": "2025-07-11T14:05:44-05:00"},"request": {"locale": "es_CO","payer": {"document": "118877455","documentType": "CC","name": "John","surname": "Doe","email": "Johny@Doe.com","mobile": "+573111111111"},"payment": {"reference": "Ord1001","description": "Pago de prueba","amount": {"currency": "USD","total": 20000},"allowPartial": false,"subscribe": false},"returnUrl": "https://mysite.com/response/32120","ipAddress": "127.0.0.1","userAgent": "Placetopay Sandbox","expiration": "2025-07-11T19:25:39.497Z"},"payment": null,"subscription": null}}';
        return $this->response(200, json_decode($response, true));
    }

    private function invalidateToken(): FulfilledPromise
    {
        if (($this->parameters()['instrument']['token']['token'] ?? null) === 'invalid_token') {
            return $this->response(400, ['status' => Status::quick(StatusType::FAILED, 'XN', 'El token usado es inválido', '2022-07-27T14:51:27-05:00')->toArray()]);
        }

        return $this->response(200, ['status' => Status::quick(StatusType::OK, '00', 'La petición se ha procesado correctamente', '2022-07-27T14:51:27-05:00')->toArray()]);
    }

    private function instrumentInformation(): FulfilledPromise
    {
        $response = '{"status": {"status": "OK","reason": "00","message": "The request has been processed successfully","date": "2021-09-21T09:26:11-05:00"},"provider": "CREDIBANCO","serviceCode": "CR_VS","cardType": "C","cardTypes": ["C","R","P"],"displayInterest": "false","requireOtp": "false","requireCvv2": "true","threeDS": "optional","credits": [{"description": "Cuotas","code": "0","groupCode": "C","type": "00","installments": ["1","2","3","6","12"]}]}';
        return $this->response(200, json_decode($response, true));
    }

    private function tokenInformation(): FulfilledPromise
    {
        $response = '{"status": {"status": "OK","reason": "00","message": "La petición se ha procesado correctamente","date": "2021-06-17T11:29:37-05:00"},"data": {"id": 1,"type": "card","token": "faketoken12f233bd8f5d42138d681bf07ea8295429df07a4af287703e30c891","subtoken": "fakesubtoken00005","franchise": "visa","franchiseName": "Visa","issuerName": "TESTING","lastDigits": "1111","validUntil": "12/29","owner": "John Doe","bin": "411111"}}';
        return $this->response(200, json_decode($response, true));
    }

    public function reverse(): FulfilledPromise
    {
        $internalReference = $this->parameters()['internalReference'] ?? null;

        if (!$internalReference) {
            return $this->response(400, [
                'status' => [
                    'status' => 'FAILED',
                    'reason' => 0,
                    'message' => 'Referencia inválida, debe ser de 1 a 32 caracteres',
                    'date' => '2021-09-14T21:26:22-05:00',
                ],
            ]);
        }

        $response = '{"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-14T21:20:06-05:00"},"payment": {"status": {"status": "APPROVED","reason": "00","message": "Aprobada","date": "2021-09-14T21:20:06-05:00"},"internalReference": 1519102359,"paymentMethod": "master","paymentMethodName": "Master","issuerName": "Banco del Pacifico, S.A.","amount": {"from": {"currency": "COP","total": "2009000.00"},"to": {"currency": "COP","total": "2009000.00"},"factor": 1},"authorization": "000000","reference": "800166551","receipt": 72406,"franchise": "RM_MC","refunded": false}}';
        return $this->response(200, json_decode($response, true));
    }

    public function gatewayTransactionData(array $overrides = []): array
    {
        return array_replace([
            'status' => Status::quick(StatusType::APPROVED, '00', 'Aprobada', '2021-09-20T21:56:29-05:00')->toArray(),
            'date' => '2021-09-20T21:56:29-05:00',
            'transactionDate' => '2021-09-20T21:56:29-05:00',
            'internalReference' => 455,
            'reference' => '1945768',
            'paymentMethod' => 'CR_VS',
            'franchise' => 'visa',
            'franchiseName' => 'Visa',
            'issuerName' => 'Testing Bank',
            'amount' => ['currency' => 'USD', 'total' => 3714],
            'conversion' => ['from' => ['currency' => 'USD', 'total' => 3714], 'to' => ['currency' => 'USD', 'total' => 3714], 'factor' => 1],
            'authorization' => '000000',
            'receipt' => 455,
            'type' => 'AUTH_ONLY',
            'refunded' => 'false',
            'lastDigits' => '0008',
            'provider' => 'CREDIBANCO',
            'discount' => null,
            'processorFields' => ['id' => 'f4ec45ea4c83039384b189df2c1a6891', 'b24' => '000'],
            'additional' => ['bin' => '411076', 'expiration' => '1228', 'credit' => ['code' => '1', 'type' => '03', 'groupCode' => 'X', 'installments' => 3]],
        ], $overrides);
    }

    private function gatewayProcess(): FulfilledPromise
    {
        $payment = $this->parameters()['payment'] ?? [];
        $amount = $payment['amount'] ?? ['currency' => 'USD', 'total' => 3714];
        $overrides = ['reference' => $payment['reference'] ?? '', 'amount' => $amount];

        if (($payment['reference'] ?? '') === 'REJECTED') {
            $overrides['status'] = Status::quick(StatusType::REJECTED, '05', 'Rechazada', '2021-09-20T21:56:29-05:00')->toArray();
            $overrides['authorization'] = '';
        }

        if (($this->parameters()['action'] ?? '') === 'checkin') {
            $overrides['type'] = 'CHECKIN';
        }

        if (!empty($this->parameters()['dispersions'])) {
            $overrides['dispersion'] = array_map(function (array $child, int $index) {
                $code = $child['metadata']['interestQueryCode'] ?? null;
                $invalidCode = $code === 'INVALID';

                return [
                    'status' => $invalidCode
                        ? Status::quick(StatusType::REJECTED, 'XN', 'El código de consulta de intereses no es válido', '2021-09-20T21:56:29-05:00')->toArray()
                        : Status::quick(StatusType::APPROVED, '00', 'Aprobada', '2021-09-20T21:56:29-05:00')->toArray(),
                    'type' => 'AUTH_ONLY',
                    'agreement' => $child['payment']['agreement'] ?? null,
                    'agreementType' => $child['payment']['agreementType'],
                    'reference' => $child['payment']['reference'],
                    'authorization' => $invalidCode ? '' : '00000' . $index,
                    'receipt' => (string)(456 + $index),
                    'amount' => $child['payment']['amount'],
                    'refunded' => false,
                    'paymentMethod' => 'CR_VS',
                    'additional' => array_filter(['installments' => $child['instrument']['credit']['installment'] ?? null]),
                ];
            }, $this->parameters()['dispersions'], array_keys($this->parameters()['dispersions']));
        }

        if (!empty($payment['dispersion'])) {
            $overrides['dispersion'] = array_map(fn (array $item, int $index) => [
                'status' => Status::quick(StatusType::APPROVED, '00', 'Aprobada', '2021-09-20T21:56:29-05:00')->toArray(),
                'type' => 'AUTH_ONLY',
                'agreement' => $item['agreement'] ?? null,
                'agreementType' => $item['agreementType'] ?? 'MERCHANT',
                'authorization' => '00000' . $index,
                'receipt' => (string)(456 + $index),
                'amount' => $item['amount'],
                'refunded' => false,
                'paymentMethod' => 'CR_VS',
            ], $payment['dispersion'], array_keys($payment['dispersion']));
        }

        return $this->response(200, $this->gatewayTransactionData($overrides));
    }

    private function gatewayQuery(): FulfilledPromise
    {
        $internalReference = $this->parameters()['internalReference'] ?? null;

        if ($internalReference === 404) {
            return $this->response(400, ['status' => Status::quick(StatusType::FAILED, 'X3', 'No existe la transacción que busca', '2021-09-20T21:56:29-05:00')->toArray()]);
        }

        return $this->response(200, $this->gatewayTransactionData(['internalReference' => (string)$internalReference]));
    }

    private function gatewaySearch(): FulfilledPromise
    {
        $reference = $this->parameters()['reference'] ?? '';

        if ($reference === 'NOT_FOUND') {
            return $this->response(200, ['status' => Status::quick(StatusType::FAILED, 'X3', 'No se encontraron transacciones', '2021-09-20T21:51:59-05:00')->toArray(), 'transactions' => []]);
        }

        return $this->response(200, [
            'status' => Status::quick(StatusType::OK, '00', 'La petición se ha procesado correctamente', '2021-09-20T21:51:59-05:00')->toArray(),
            'transactions' => [
                $this->gatewayTransactionData(['internalReference' => 453, 'reference' => $reference, 'status' => Status::quick(StatusType::REJECTED, '05', 'Rechazada', '2021-09-20T21:51:59-05:00')->toArray()]),
                $this->gatewayTransactionData(['internalReference' => 454, 'reference' => $reference]),
            ],
        ]);
    }

    private function gatewayInformation(): FulfilledPromise
    {
        $response = json_decode((string)$this->instrumentInformation()->wait()->getBody(), true);
        $dispersions = $this->parameters()['dispersions'] ?? [];

        if ($dispersions) {
            $response['dispersions'] = array_map(fn (array $dispersion) => [
                'agreementType' => $dispersion['payment']['agreementType'],
                'agreement' => $dispersion['payment']['agreement'] ?? null,
                'reference' => $dispersion['payment']['reference'],
                'credits' => [
                    ['description' => 'Cuotas sin interés', 'kind' => 'MERCHANT_WITHOUT_INTEREST', 'installment' => 3],
                    ['description' => 'Cuotas', 'kind' => 'ISSUER_UNKNOWN', 'installment' => 5],
                ],
            ], $dispersions);
        }

        return $this->response(200, $response);
    }

    private function gatewayInterests(): FulfilledPromise
    {
        $dispersions = $this->parameters()['dispersions'] ?? [];

        if ($dispersions) {
            $parentCredit = $this->parameters()['instrument']['credit'] ?? null;

            return $this->response(200, [
                'status' => Status::quick(StatusType::OK, '00', 'La petición se ha procesado correctamente', '2021-09-22T16:08:19-05:00')->toArray(),
                'dispersions' => array_map(function (array $dispersion) use ($parentCredit) {
                    $credit = $dispersion['instrument']['credit'] ?? $parentCredit;
                    $child = [
                        'agreementType' => $dispersion['payment']['agreementType'],
                        'agreement' => $dispersion['payment']['agreement'] ?? null,
                        'reference' => $dispersion['payment']['reference'],
                        'provider' => 'PAYSTUDIO',
                    ];

                    if (!$credit) {
                        return ['status' => Status::quick(StatusType::FAILED, 'BR', 'No se ha provisto un tipo de crédito válido', '2021-09-22T16:08:19-05:00')->toArray(), ...$child];
                    }

                    $total = $dispersion['payment']['amount']['total'];

                    return [
                        'status' => Status::quick(StatusType::OK, '00', 'La petición se ha procesado correctamente', '2021-09-22T16:08:19-05:00')->toArray(),
                        ...$child,
                        'values' => ['original' => $total, 'installment' => round($total / $credit['installment'], 2), 'interest' => 0, 'total' => $total],
                        'conversion' => null,
                        'additional' => ['interestQueryCode' => 'IQC-' . ($dispersion['payment']['agreement'] ?? 'MAIN')],
                    ];
                }, $dispersions),
            ]);
        }

        $total = $this->parameters()['payment']['amount']['total'] ?? 0;
        $installments = $this->parameters()['instrument']['credit']['installment'] ?? 1;

        return $this->response(200, [
            'status' => Status::quick(StatusType::OK, '00', 'La petición se ha procesado correctamente', '2021-09-22T16:08:19-05:00')->toArray(),
            'provider' => 'PAYSTUDIO',
            'values' => ['original' => $total, 'installment' => $total / $installments, 'interest' => 0, 'total' => $total],
            'conversion' => null,
            'additional' => ['interestQueryCode' => 'IQC-123'],
        ]);
    }

    private function gatewayTokenize(): FulfilledPromise
    {
        $number = $this->parameters()['instrument']['card']['number'] ?? '';

        if (($this->parameters()['subscription']['reference'] ?? '') === 'REJECTED') {
            return $this->response(200, [
                'status' => Status::quick(StatusType::REJECTED, 'NV', 'La tarjeta no pudo ser validada', '2021-09-22T16:08:19-05:00')->toArray(),
                'provider' => 'PAYSTUDIO',
            ]);
        }

        return $this->response(200, [
            'status' => Status::quick(StatusType::OK, '00', 'Proceso satisfactorio', '2021-09-22T16:08:19-05:00')->toArray(),
            'provider' => 'PAYSTUDIO',
            'instrument' => [
                'token' => [
                    'token' => 'e07ca9986cf0ecac8a557322ab4c4fe0e2c8d9cbab4f1ab4a0d4c5b5f4c1e6d7',
                    'subtoken' => '8613420011350081',
                    'franchise' => 'visa',
                    'franchiseName' => 'Visa',
                    'issuerName' => 'BANCO DE PRUEBAS',
                    'lastDigits' => substr($number, -4),
                    'validUntil' => '2029-12-31',
                    'bin' => substr($number, 0, 6),
                ],
            ],
        ]);
    }

    private function gatewayInvalidate(): FulfilledPromise
    {
        $token = $this->parameters()['instrument']['token'] ?? [];

        if (($token['token'] ?? $token['subtoken'] ?? null) === 'NOT_FOUND') {
            return $this->response(400, ['status' => Status::quick(StatusType::FAILED, 'XN', 'No se ha encontrado un token con la información provista', '2021-09-22T16:08:19-05:00')->toArray()]);
        }

        return $this->response(200, ['status' => Status::quick(StatusType::OK, '00', 'La petición se ha procesado correctamente', '2021-09-22T16:08:19-05:00')->toArray()]);
    }

    private function gatewayTransaction(): FulfilledPromise
    {
        $parameters = $this->parameters();

        if (($parameters['internalReference'] ?? null) === 404) {
            return $this->response(400, ['status' => Status::quick(StatusType::FAILED, 'X3', 'No existe la transacción que busca', '2021-09-20T21:56:29-05:00')->toArray()]);
        }

        $type = match ($parameters['action'] ?? null) {
            'reverse', 'refund' => 'REFUND',
            'checkout' => 'CHECKOUT',
            'reauthorization' => 'REAUTHORIZATION',
            'confirm' => 'AUTH_CONFIRM',
            'cancel' => 'AUTH_CANCEL',
            default => throw new Exception('No gateway transaction action mocked ' . ($parameters['action'] ?? '')),
        };

        return $this->response(200, $this->gatewayTransactionData(array_filter([
            'internalReference' => $parameters['internalReference'] + 1,
            'type' => $type,
            'amount' => $parameters['payment']['amount'] ?? null,
        ])));
    }

    private function handleAuthentication(string $path): void
    {
        $auth = $this->parameters['auth'] ?? null;
        if (!$auth || !isset($auth['login']) || !isset($auth['tranKey']) || !isset($auth['seed']) || !isset($auth['nonce'])) {
            throw new Exception('Autenticación fallida 106', 106);
        }

        if (($auth['additional']['testing-auth'] ?? '') == 'ERROR-200') {
            throw new Exception('Autenticación fallida 200', 200);
        }

        if ($auth['login'] == 'failed_login') {
            throw new Exception('Autenticación fallida 101', 101);
        }

        $algorithms = str_starts_with($path, '/api/gateway/') || str_starts_with($path, '/gateway/') ? ['sha256'] : ['sha1', 'sha256'];
        $digests = array_map(
            fn (string $algorithm) => base64_encode(hash($algorithm, base64_decode($auth['nonce']) . $auth['seed'] . self::TRAN_KEY, true)),
            $algorithms,
        );

        if (!in_array($auth['tranKey'], $digests, true)) {
            throw new Exception('Autenticación fallida 102', 102);
        }
    }
}
