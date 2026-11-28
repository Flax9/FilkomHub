<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\AudienceResolver;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\Publisher;
use App\Modules\Portal\Services\AnnouncementService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Kelola pengumuman (SCR-11): buat & jadwalkan pengumuman, statistik baca,
 * persetujuan kegiatan LO/LSO (Humas), dan pengelolaan hak penerbit (Admin Portal).
 */
#[Layout('layouts.app')]
#[Title('Kelola pengumuman')]
class AnnouncementManager extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'buat';

    public string $title = '';

    public string $body = '';

    public string $category = 'Akademik';

    public string $prodi = 'Semua';

    public string $angkatan = 'Semua';

    public string $audienceRole = 'Mahasiswa';

    public bool $isMandatory = false;

    public string $publishMode = 'now';

    public string $publishedAt = '';

    public string $expiresAt = '';

    /** @var mixed */
    public $attachment = null;

    public bool $showConfirmModal = false;

    public int $estimatedRecipients = 0;

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    // Form hak penerbit (Admin Portal)
    public string $publisherUserId = '';

    public string $publisherType = Publisher::TYPE_HUMAS;

    public string $organizationName = '';

    public string $scopeType = Publisher::SCOPE_ALL;

    public string $scopeValue = '';

    public ?int $transferPublisherId = null;

    public string $transferUserId = '';

    public function mount(AnnouncementService $announcements, AudienceResolver $resolver): void
    {
        $user = auth()->user();
        abort_unless($announcements->canManage($user), 403);

        $publisher = $announcements->publisherFor($user);
        $allowedProdis = $publisher
            ? $resolver->allowedProdiOptions($publisher->publisher_type, $publisher->scope_type, $publisher->scope_value)
            : ['Semua', ...AudienceResolver::PRODI_LIST];
        $allowedRoles = $publisher
            ? $resolver->allowedRoleOptions($publisher->publisher_type)
            : AudienceResolver::ROLE_AUDIENCES;

        $this->prodi = $allowedProdis[0] ?? 'Semua';
        $this->audienceRole = $allowedRoles[0] ?? 'Mahasiswa';
        $this->publishedAt = now()->addHour()->format('Y-m-d\TH:i');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['buat', 'statistik', 'lolso', 'penerbit'], true)) {
            $this->tab = $tab;
        }
    }

    public function previewPublish(AnnouncementService $announcements, AudienceResolver $resolver): void
    {
        $user = auth()->user();
        $publisher = $this->resolveActivePublisher($user, $announcements);

        $allowedProdis = $resolver->allowedProdiOptions($publisher->publisher_type, $publisher->scope_type, $publisher->scope_value);
        $allowedRoles = $resolver->allowedRoleOptions($publisher->publisher_type);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category' => ['required', Rule::in(Announcement::CATEGORIES)],
            'prodi' => ['required', Rule::in($allowedProdis)],
            'angkatan' => ['required', Rule::in(['Semua', ...AudienceResolver::ANGKATAN_LIST])],
            'audienceRole' => ['required', Rule::in($allowedRoles)],
            'publishMode' => ['required', Rule::in(['now', 'later'])],
            'publishedAt' => ['required_if:publishMode,later', 'nullable', 'date'],
            'expiresAt' => ['nullable', 'date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'body.required' => 'Isi pengumuman wajib diisi.',
            'attachment.mimes' => 'Lampiran harus berformat PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $this->estimatedRecipients = $resolver->estimateRecipients($this->prodi, $this->angkatan, $this->audienceRole);
        $this->showConfirmModal = true;
    }

    public function cancelConfirm(): void
    {
        $this->showConfirmModal = false;
    }

    public function confirmPublish(AnnouncementService $announcements): void
    {
        $user = auth()->user();
        $publisher = $this->resolveActivePublisher($user, $announcements);

        $announcement = $announcements->create($user, $publisher, [
            'title' => $this->title,
            'body' => $this->body,
            'category' => $this->category,
            'prodi' => $this->prodi,
            'angkatan' => $this->angkatan,
            'role' => $this->audienceRole,
            'is_mandatory' => $this->isMandatory,
            'publish_mode' => $this->publishMode,
            'published_at' => $this->publishedAt,
            'expires_at' => $this->expiresAt !== '' ? $this->expiresAt : null,
        ], $this->attachment);

        $this->showConfirmModal = false;
        $this->reset(['title', 'body', 'isMandatory', 'expiresAt', 'attachment']);
        $this->publishMode = 'now';
        $this->tab = $announcement->status === Announcement::STATUS_MENUNGGU ? 'lolso' : 'statistik';

        $toastMsg = match ($announcement->status) {
            Announcement::STATUS_MENUNGGU => 'Usulan kegiatan LO/LSO dikirim ke Humas untuk persetujuan.',
            Announcement::STATUS_TERJADWAL => 'Pengumuman dijadwalkan untuk diterbitkan.',
            default => 'Pengumuman terbit untuk '.number_format($announcement->estimated_recipients, 0, ',', '.').' perkiraan penerima.',
        };

        $this->dispatch('toast', message: $toastMsg);
    }

    public function approveLolso(int $announcementId, AnnouncementService $announcements): void
    {
        $user = auth()->user();
        abort_unless($announcements->canApproveLolso($user), 403);

        $announcement = Announcement::query()->findOrFail($announcementId);
        $announcements->approveLolso($user, $announcement);

        $this->dispatch('toast', message: 'Pengumuman LO/LSO disetujui dan diterbitkan.');
    }

    public function openRejectModal(int $announcementId): void
    {
        $this->rejectingId = $announcementId;
        $this->rejectionReason = '';
    }

    public function cancelReject(): void
    {
        $this->rejectingId = null;
        $this->rejectionReason = '';
    }

    public function confirmReject(AnnouncementService $announcements): void
    {
        $user = auth()->user();
        abort_unless($announcements->canApproveLolso($user), 403);

        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:3'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $announcement = Announcement::query()->findOrFail((int) $this->rejectingId);
        $announcements->rejectLolso($user, $announcement, $this->rejectionReason);

        $this->rejectingId = null;
        $this->rejectionReason = '';
        $this->dispatch('toast', message: 'Usulan ditolak. Pengurus menerima alasan lewat notifikasi.');
    }

    public function savePublisher(AnnouncementService $announcements): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $this->validate([
            'publisherUserId' => ['required', 'integer', Rule::exists(User::class, 'id')],
            'publisherType' => ['required', Rule::in([Publisher::TYPE_HUMAS, Publisher::TYPE_KAPRODI, Publisher::TYPE_UNIT, Publisher::TYPE_LOLSO])],
            'organizationName' => ['nullable', 'string', 'max:128'],
            'scopeType' => ['required', Rule::in([Publisher::SCOPE_ALL, Publisher::SCOPE_PRODI, Publisher::SCOPE_DEPARTMENT])],
            'scopeValue' => ['nullable', 'string', 'max:128'],
        ]);

        $announcements->upsertPublisher($user, [
            'user_id' => (int) $this->publisherUserId,
            'publisher_type' => $this->publisherType,
            'organization_name' => $this->organizationName !== '' ? $this->organizationName : null,
            'scope_type' => $this->scopeType,
            'scope_value' => $this->scopeValue !== '' ? $this->scopeValue : null,
            'is_active' => true,
        ]);

        $this->reset(['publisherUserId', 'organizationName', 'scopeValue']);
        $this->dispatch('toast', message: 'Hak penerbit berhasil disimpan.');
    }

    public function startTransfer(int $publisherId): void
    {
        $this->transferPublisherId = $publisherId;
        $this->transferUserId = '';
    }

    public function confirmTransfer(AnnouncementService $announcements): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $this->validate([
            'transferUserId' => ['required', 'integer', Rule::exists(User::class, 'id')],
        ]);

        $publisher = Publisher::query()->findOrFail((int) $this->transferPublisherId);
        $announcements->transferLolsoPublisher($user, $publisher, (int) $this->transferUserId);

        $this->transferPublisherId = null;
        $this->transferUserId = '';
        $this->dispatch('toast', message: 'Akun penerbit berhasil dialihkan ke pengurus baru.');
    }

    public function render(AnnouncementService $announcements, AudienceResolver $resolver): View
    {
        $user = auth()->user();
        $publisher = $this->resolveActivePublisher($user, $announcements);
        $canApprove = $announcements->canApproveLolso($user);
        $isAdminPortal = $user->hasRole(Role::ADMIN_PORTAL);

        $lolsoItems = $canApprove ? $announcements->lolsoQueue() : collect();
        $pendingLolsoCount = $lolsoItems->where('status', Announcement::STATUS_MENUNGGU)->count();

        return view('portal::livewire.announcement-manager', [
            'publisher' => $publisher,
            'allowedProdis' => $resolver->allowedProdiOptions($publisher->publisher_type, $publisher->scope_type, $publisher->scope_value),
            'allowedRoles' => $resolver->allowedRoleOptions($publisher->publisher_type),
            'angkatanOptions' => ['Semua', ...AudienceResolver::ANGKATAN_LIST],
            'categories' => Announcement::CATEGORIES,
            'statsAnnouncements' => $announcements->listForManagement($user),
            'lolsoItems' => $lolsoItems,
            'pendingLolsoCount' => $pendingLolsoCount,
            'canApproveLolso' => $canApprove,
            'isAdminPortal' => $isAdminPortal,
            'publishers' => $isAdminPortal ? Publisher::query()->orderBy('id')->get() : collect(),
            'allUsers' => $isAdminPortal ? User::query()->orderBy('name')->get(['id', 'name', 'nim_nip', 'role']) : collect(),
        ]);
    }

    private function resolveActivePublisher(User $user, AnnouncementService $announcements): Publisher
    {
        $publisher = $announcements->publisherFor($user);
        if ($publisher !== null) {
            return $publisher;
        }

        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        return Publisher::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'publisher_type' => Publisher::TYPE_HUMAS,
                'organization_name' => 'Tim Humas FILKOM',
                'scope_type' => Publisher::SCOPE_ALL,
                'scope_value' => null,
                'is_active' => true,
            ],
        );
    }
}
