<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use \Illuminate\Http\JsonResponse;

class FileinstanceException extends \Exception {

	/**
	 * Render the Exception
	 */
	 public function render(Request $request) : JsonResponse
	 {
		// api-request
        return response()->json(['error'=> $this->getMessage()], 422);
	 }
}