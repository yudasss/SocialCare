<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BusinessException extends Exception
{
    /**
     * Detail errors atau konteks kegagalan bisnis.
     *
     * @var mixed
     */
    protected mixed $errors;

    public function __construct(
        string $message = 'Terjadi pelanggaran aturan bisnis aplikasi.',
        int $code = Response::HTTP_UNPROCESSABLE_ENTITY,
        mixed $errors = null,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }

    /**
     * Render response JSON standar ketika exception dilempar.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'errors' => $this->errors,
        ], $this->getCode() ?: Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Mengambil detail errors.
     */
    public function getErrors(): mixed
    {
        return $this->errors;
    }
}

