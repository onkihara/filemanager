<?php

namespace App\Exceptions;

use \Illuminate\Http\Request;
use \Illuminate\Http\JsonResponse;

class AuthorizationException extends \Exception {

	/**
	 * Render the exception as a JSON response.
	 *
	 * @param mixed $request
	 */
	public function render(Request $request) : JsonResponse
	{
		return response()->json(['error' => $this->getMessage()], 422);
	}
}