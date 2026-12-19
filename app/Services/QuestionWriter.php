<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionWriter
{
    public function validate(array $input): array
    {
        $data = validator($input, [
            'type' => ['required', Rule::in(array_keys(Question::TYPES))],
            'difficulty' => ['sometimes', 'required', Rule::in(array_keys(Question::DIFFICULTIES))],
            'prompt' => 'required|string|max:8000', 'weight' => 'required|integer|min:1|max:1000',
            'position' => 'required|integer|min:1|max:10000',
            'options' => 'nullable|string|max:5100', 'key' => 'nullable|string|max:5000',
            'explanation' => 'nullable|string|max:8000', 'reference_material' => 'nullable|string|max:4000',
        ])->validate();

        $options = $data['type'] === 'boolean' ? ['Benar', 'Salah'] : $this->lines($data['options'] ?? '');
        $key = $this->lines($data['key'] ?? '');
        if (in_array($data['type'], ['choice', 'multiple', 'boolean'], true)) {
            if (count($options) < 2 || count($options) > 10 || collect($options)->contains(fn ($option) => mb_strlen($option) > 500)) {
                throw ValidationException::withMessages(['options' => 'Masukkan 2–10 pilihan, maksimal 500 karakter per pilihan.']);
            }
            $numbers = array_map('trim', explode(',', $data['key'] ?? ''));
            if (($data['type'] !== 'multiple' && count($numbers) !== 1)
                || ! collect($numbers)->every(fn ($number) => ctype_digit($number) && (int) $number >= 1 && (int) $number <= count($options))) {
                throw ValidationException::withMessages(['key' => 'Masukkan nomor pilihan yang benar. Pisahkan dengan koma untuk pilihan ganda kompleks.']);
            }
            $key = array_values(array_unique(array_map(fn ($number) => (int) $number - 1, $numbers)));
            sort($key);
        } elseif ($data['type'] === 'short' && ! $key) {
            throw ValidationException::withMessages(['key' => 'Masukkan minimal satu jawaban yang diterima.']);
        } else {
            $options = [];
        }
        if ($data['type'] === 'essay') {
            $key = [];
        }

        return [
            'attributes' => collect($data)->only(['type', 'prompt', 'weight', 'position', 'difficulty', 'explanation', 'reference_material'])->all()
                + ['active' => (bool) ($input['active'] ?? false), 'answer_key' => $key],
            'options' => $options,
        ];
    }

    public function write(Exam $exam, array $data, ?Question $question = null): void
    {
        $question ??= $exam->questions()->make();
        $question->fill($data['attributes'])->save();
        $question->options()->delete();
        foreach ($data['options'] as $index => $option) {
            $question->options()->create(['position' => $index, 'label' => $option]);
        }
    }

    private function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text)), fn ($line) => $line !== ''));
    }
}
