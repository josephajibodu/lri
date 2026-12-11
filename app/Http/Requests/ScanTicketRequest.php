<?php

namespace App\Http\Requests;

use App\Enums\ScanMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What the headset scanner read from a ticket's QR code, or what staff typed from under it: the ticket's code, or
 * the headset desk link the QR code holds, and whether it was scanned to give a headset or take one back. A scan with
 * no side counts as check-in, as the scanner sent before it had a check-out side. Who may send it is decided by the
 * route's middleware.
 */
class ScanTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:500'],
            'mode' => ['nullable', Rule::enum(ScanMode::class)],
        ];
    }

    /**
     * Which side of the scanner the ticket was scanned on.
     */
    public function mode(): ScanMode
    {
        return ScanMode::tryFrom((string) $this->validated('mode')) ?? ScanMode::CheckIn;
    }
}
