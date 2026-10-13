<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // Validação dos dados informados pelo cliente
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'cpf' => ['nullable', 'string', 'max:14'],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        !\is_string($value)
                        || !\preg_match('/^\+?[\d\s().-]+$/', $value)
                    ) {
                        $fail("Informe um número de telefone válido no campo {$attribute}.");

                        return;
                    }

                    $digits = $this->phoneDigits($value);

                    if (!\in_array(\strlen($digits), [10, 11], true)) {
                        $fail('Informe o telefone com DDD.');
                    }
                },
            ],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        if (!empty($validated['phone'])) {
            $digits = $this->phoneDigits($validated['phone']);

            $areaCode = \substr($digits, 0, 2);
            $subscriberNumber = \substr($digits, 2);
            $splitAt = \strlen($subscriberNumber) === 9 ? 5 : 4;

            $validated['phone'] = \sprintf(
                '(%s) %s-%s',
                $areaCode,
                \substr($subscriberNumber, 0, $splitAt),
                \substr($subscriberNumber, $splitAt)
            );
        }

        $user = $request->user();

        // Preenche os dados validados (a criptografia acontece automaticamente)
        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    private function phoneDigits(string $phone): string
    {
        $digits = \preg_replace('/\D/', '', $phone) ?? '';

        if (
            \in_array(\strlen($digits), [12, 13], true)
            && \str_starts_with($digits, '55')
        ) {
            return \substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
