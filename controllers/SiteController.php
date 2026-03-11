<?php
/**
 * SiteController — default fallback controller.
 * Provides error handling action for the Yii2 error handler.
 */

namespace app\controllers;

use yii\web\Controller;
use yii\web\HttpException;
use yii\web\Response;

class SiteController extends Controller
{
    /**
     * Error action — returns errors in JSON format for API consistency.
     *
     * @return array
     */
    public function actionError(): array
    {
        \Yii::$app->response->format = Response::FORMAT_JSON;

        $exception = \Yii::$app->errorHandler->exception;

        $statusCode = 500;
        if ($exception instanceof HttpException) {
            $statusCode = $exception->statusCode;
        }

        return [
            'success' => false,
            'message' => $exception ? $exception->getMessage() : 'An unexpected error occurred.',
            'code' => $statusCode,
        ];
    }
}
