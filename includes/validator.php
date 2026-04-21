<?php

class Validator {
    private array $errors  = [];
    private array $data    = [];

    /**
     * Proses & validasi semua field dari $_POST
     */
    public function validate(array $post): bool {
        // Proses membersihkan input agar aman digunain
        $raw = array_map(fn($v) => is_string($v) ? trim(strip_tags($v)) : $v, $post);

        // Nama Depan 
        $fn = $raw['first_name'] ?? '';
        if (empty($fn)) {
            $this->errors['first_name'] = 'First name wajib diisi.';
        } elseif (strlen($fn) < 2 || strlen($fn) > 50) {
            $this->errors['first_name'] = 'First name harus 2–50 karakter.';
        } elseif (!preg_match('/^[\p{L}\s\'-]+$/u', $fn)) {
            $this->errors['first_name'] = 'First name hanya boleh huruf, spasi, atau tanda hubung.';
        } else {
            $this->data['first_name'] = ucfirst(strtolower($fn));
        }

        // Nama Belakang 
        $ln = $raw['last_name'] ?? '';
        if (empty($ln)) {
            $this->errors['last_name'] = 'Last name wajib diisi.';
        } elseif (strlen($ln) < 2 || strlen($ln) > 50) {
            $this->errors['last_name'] = 'Last name harus 2–50 karakter.';
        } elseif (!preg_match('/^[\p{L}\s\'-]+$/u', $ln)) {
            $this->errors['last_name'] = 'Last name hanya boleh huruf, spasi, atau tanda hubung.';
        } else {
            $this->data['last_name'] = ucfirst(strtolower($ln));
        }

        // Email
        $email = $raw['email'] ?? '';
        if (empty($email)) {
            $this->errors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors['email'] = 'Format email tidak valid.';
        } elseif (strlen($email) > 255) {
            $this->errors['email'] = 'Email terlalu panjang.';
        } else {
            $this->data['email'] = strtolower($email);
        }

        // Nama Perusahaan
        $company = $raw['company'] ?? '';
        $this->data['company'] = strlen($company) <= 100
            ? $company
            : substr($company, 0, 100);

        // Inquiry Type 
        $validTypes = ['hire', 'collaboration', 'freelance', 'other'];
        $type = $raw['inquiry_type'] ?? '';
        if (empty($type) || !in_array($type, $validTypes)) {
            $this->errors['inquiry_type'] = 'Pilih jenis inquiry yang valid.';
        } else {
            $this->data['inquiry_type'] = $type;
        }

        // Budget Project atau Gaji
        $validBudgets = ['', 'under_1m', '1m_5m', '5m_15m', 'above_15m', 'discuss'];
        $budget = $raw['budget'] ?? '';
        $this->data['budget'] = in_array($budget, $validBudgets) ? $budget : '';

        // Waktu Project
        $validTimelines = ['', 'asap', '1_month', '1_3_months', 'flexible'];
        $timeline = $raw['timeline'] ?? '';
        $this->data['timeline'] = in_array($timeline, $validTimelines) ? $timeline : '';

        // Isi Teks
        $msg = $raw['message'] ?? '';
        if (empty($msg)) {
            $this->errors['message'] = 'Pesan wajib diisi.';
        } elseif (strlen($msg) < 1) {
            $this->errors['message'] = 'Pesan terlalu singkat (minimal 1 karakter).';
        } elseif (strlen($msg) > 3000) {
            $this->errors['message'] = 'Pesan terlalu panjang (maksimal 3000 karakter).';
        } else {
            $this->data['message'] = $msg;
        }

        // Udah ga kepake 
        $website = $raw['website'] ?? '';
        if (!empty($website)) {
            if (!filter_var($website, FILTER_VALIDATE_URL)) {
                $this->errors['website'] = 'Format URL tidak valid.';
            } elseif (strlen($website) > 300) {
                $this->errors['website'] = 'URL terlalu panjang.';
            } else {
                $this->data['website'] = $website;
            }
        } else {
            $this->data['website'] = '';
        }

        // Informasi saya
        $validSources = ['', 'linkedin', 'github', 'instagram', 'referral', 'google', 'other'];
        $source = $raw['source'] ?? '';
        $this->data['source'] = in_array($source, $validSources) ? $source : '';

        // Checkbox setuju (harus dicentang)
        if (empty($raw['agree'])) {
            $this->errors['agree'] = 'Kamu harus menyetujui ketentuan penggunaan data.';
        }

        if (!empty($post['hp'])) {
            $this->errors['_spam'] = 'Spam detected.';
        }

        return empty($this->errors);
    }

    public function getErrors(): array  { return $this->errors; }
    public function getData(): array    { return $this->data; }

    /** Helper: ambil error satu field */
    public function getError(string $field): string {
        return $this->errors[$field] ?? '';
    }
}