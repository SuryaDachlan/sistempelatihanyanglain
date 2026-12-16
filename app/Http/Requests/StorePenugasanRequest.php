<?php

namespace App\Http\Requests;

use App\Http\Controllers\Controller;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePenugasanRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        $pelatihan = $this->route('pelatihan');

        if ($pelatihan instanceof Pelatihan) {
            $tab = Controller::resolvePelatihanTab($this, 'overview');

            return route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => $tab]);
        }

        return parent::getRedirectUrl();
    }

    public function authorize(): bool
    {
        $pelatihan = $this->route('pelatihan');

        return $pelatihan instanceof Pelatihan
            && $this->user()?->can('kelola-penugasan', $pelatihan) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pelatihan = $this->route('pelatihan');
        $allowedSubRoles = ($pelatihan instanceof Pelatihan && $this->user()?->can('tunjuk-pj', $pelatihan) === true)
            ? Penugasan::SUB_ROLES
            : ['tim'];

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id_user')
                    ->where('status_aktif', true)
                    ->whereNot('role', 'Super Admin'),
            ],
            'sub_role' => ['required', Rule::in($allowedSubRoles)],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['user_id', 'sub_role'])) {
                    return;
                }

                $pelatihan = $this->route('pelatihan');

                if (! $pelatihan instanceof Pelatihan) {
                    return;
                }

                $subRole = $this->string('sub_role')->toString();
                $pelatihanId = $subRole === 'ketua_kejuruan' ? null : $pelatihan->getKey();
                $kejuruanId = $subRole === 'ketua_kejuruan' ? $pelatihan->id_kejuruan : null;

                $exists = Penugasan::where('user_id', $this->integer('user_id'))
                    ->where('sub_role', $subRole)
                    ->where('pelatihan_id', $pelatihanId)
                    ->where('kejuruan_id', $kejuruanId)
                    ->where('status', Penugasan::STATUS_AKTIF)
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('user_id', 'Pengguna ini sudah memiliki penugasan aktif dengan peran dan konteks yang sama.');
                }
            },
        ];
    }
}
