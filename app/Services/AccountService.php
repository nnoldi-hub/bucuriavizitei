<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Publisher;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Conturi de acces pentru vestitori (supraveghetori, asistenți, coordonatori). */
class AccountService
{
    /** Parolă ușor de dictat/scris pe telefon (fără caractere care se confundă). */
    public function makePassword(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $p = '';
        for ($i = 0; $i < 10; $i++) {
            $p .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return substr($p, 0, 5).'-'.substr($p, 5);
    }

    /** @return array{user: User, password: string} */
    public function createForPublisher(Publisher $p, string $email, UserRole $role = UserRole::Supraveghetor): array
    {
        $email = mb_strtolower(trim($email));

        if (User::where('email', $email)->where('id', '!=', $p->user_id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Există deja un cont cu acest email.']);
        }

        $password = $this->makePassword();

        $user = $p->user ?? new User;
        $user->fill([
            'name' => $p->full_name,
            'email' => $email,
            'phone' => $p->phone,
            'role' => $role,
            'password' => $password,
        ])->save();

        $p->forceFill(['user_id' => $user->id, 'email' => $p->email ?: $email])->saveQuietly();

        return ['user' => $user, 'password' => $password];
    }

    /** @return string parola nouă */
    public function resetPassword(User $user): string
    {
        $password = $this->makePassword();
        $user->update(['password' => $password]);

        return $password;
    }

    public function welcomeMessage(Publisher $p, string $email, string $password): string
    {
        return "Bună, {$p->first_name}! 🙂\n"
            ."Ți-am făcut cont în aplicația de vizite de încurajare a congregației.\n\n"
            ."🔗 ".url('/admin')."\n"
            ."📧 Email: {$email}\n"
            ."🔑 Parolă: {$password}\n\n"
            ."După prima intrare, schimbă parola din colțul din dreapta sus → Profil.\n"
            ."Vei vedea frații, vârstnicii, echipele și vizitele din grupa ta.";
    }

    public function whatsappUrl(Publisher $p, string $text): ?string
    {
        $n = Phone::forWhatsApp($p->phone);

        return $n ? "https://wa.me/{$n}?text=".rawurlencode($text) : null;
    }
}
