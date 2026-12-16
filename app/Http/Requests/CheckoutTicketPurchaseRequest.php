<?php

namespace App\Http\Requests;

use App\Models\TicketOrder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CheckoutTicketPurchaseRequest extends StoreTicketPurchaseRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $token = $this->input('checkout_token');

        if (
            $this->user() !== null
            && is_string($token)
            && Str::isUuid($token)
            && TicketOrder::where('user_id', $this->user()->getKey())
                ->where('checkout_token', $token)
                ->exists()
        ) {
            $rules['visit_date'] = ['bail', 'required', 'date_format:Y-m-d'];
        }

        // Format identitas mengikuti jenis wisatawan.
        $identityRules = $this->input('visitor_type') === 'domestik'
            ? ['required', 'string', 'regex:/^\d{16}$/']
            : ['required', 'string', 'min:5', 'max:50', 'regex:/^[A-Za-z0-9]+$/'];

        // Nama harus mengandung huruf dan boleh menggunakan
        // spasi, tanda titik, apostrof, serta tanda hubung.
        $nameRules = [
            'required',
            'string',
            'max:255',
            'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s.\'-]*$/u',
        ];

        return array_merge($rules, [
            'checkout_token' => [
                $this->expectsJson() ? 'nullable' : 'required',
                'uuid',
            ],
            'booker_is_visitor' => ['sometimes', 'boolean'],
            'visitor_type' => ['required', Rule::in(['domestik', 'mancanegara'])],

            'booker' => ['required', 'array'],
            'booker.name' => $nameRules,
            'booker.identity_number' => $identityRules,
            'booker.phone' => [
                'required',
                'string',
                'max:25',
                'regex:/^\+?[0-9][0-9 ()-]{5,24}$/',
            ],
            'booker.email' => ['required', 'email', 'max:255'],

            'items.*.ticket_reference' => ['required', 'string', 'max:64'],
            'items.*.visitors' => [
                'required',
                'array',
                'list',
                'min:1',
                'max:4',
            ],
            'items.*.visitors.*' => ['required', 'array'],
            'items.*.visitors.*.name' => $nameRules,
            'items.*.visitors.*.identity_number' => $identityRules,
            'items.*.visitors.*.age_category' => [
                'required',
                Rule::in(['adult', 'child']),
            ],
        ]);
    }

    public function after(): array
    {
        return [
            ...parent::after(),

            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->boolean('booker_is_visitor')) {
                    $firstAdult = collect($this->input('items'))
                        ->flatMap(fn ($item) => $item['visitors'])
                        ->firstWhere('age_category', 'adult');

                    if (
                        $firstAdult === null
                        || $firstAdult['name'] !== $this->input('booker.name')
                        || $firstAdult['identity_number'] !== $this->input('booker.identity_number')
                    ) {
                        $validator->errors()->add(
                            'booker_is_visitor',
                            'Pemesan yang ikut berkunjung harus tercatat sebagai pengunjung dewasa pertama.'
                        );
                    }
                }

                foreach ($this->input('items') as $index => $item) {
                    $visitors = collect($item['visitors']);

                    if (
                        $visitors->where('age_category', 'adult')->count() !== (int) $item['adult_quantity']
                        || $visitors->where('age_category', 'child')->count() !== (int) $item['child_quantity']
                    ) {
                        $validator->errors()->add(
                            "items.{$index}.visitors",
                            'Jumlah pengunjung dewasa dan anak harus sesuai dengan jumlah tiket pada item tersebut.'
                        );
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        $identityFormatMessage = $this->input('visitor_type') === 'domestik'
            ? 'Nomor identitas harus terdiri dari tepat 16 digit angka.'
            : 'Nomor paspor harus terdiri dari huruf dan angka tanpa spasi atau simbol.';

        return array_merge(parent::messages(), [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa array.',
            'list' => ':attribute harus berupa daftar berurutan.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max' => ':attribute melebihi batas :max.',
            'min' => ':attribute harus berisi minimal :min.',

            'booker.name.regex' => 'Nama pemesan harus berupa nama yang valid.',
            'items.*.visitors.*.name.regex' => 'Nama pengunjung harus berupa nama yang valid.',

            'booker.identity_number.regex' => $identityFormatMessage,
            'items.*.visitors.*.identity_number.regex' => $identityFormatMessage,

            'booker.email.email' => 'Email pemesan tidak valid.',
            'booker.phone.regex' => 'Nomor telepon pemesan tidak valid.',
        ]);
    }

    public function attributes(): array
    {
        return [
            'checkout_token' => 'token checkout',
            'visitor_type' => 'jenis wisatawan',
            'booker' => 'identitas pemesan',
            'booker.name' => 'nama pemesan',
            'booker.identity_number' => 'nomor identitas pemesan',
            'booker.phone' => 'nomor telepon pemesan',
            'booker.email' => 'email pemesan',
            'items.*.ticket_reference' => 'referensi tiket',
            'items.*.visitors' => 'daftar pengunjung',
            'items.*.visitors.*' => 'data pengunjung',
            'items.*.visitors.*.name' => 'nama pengunjung',
            'items.*.visitors.*.identity_number' => 'nomor identitas pengunjung',
            'items.*.visitors.*.age_category' => 'kategori usia pengunjung',
        ];
    }
}
