<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Http\Resources\ContactStatsResource;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam,QueryParam,Response,ResponseFromApiResource};

/**
 * @group Contact management
 *
 * @subgroup Contacts
 */
class ContactController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read')->only(['favorites', 'show']);
        $this->middleware('abilities:write')->only(['favorite', 'unfavorite', 'toggleFavorite', 'updateNote']);

        parent::__construct();
    }

    /**
     * List favorite contacts.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    public function index(Request $request)
    {
        $contacts = $this->buildContactListQuery($request)
            ->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }

    /**
     * List favorite contacts.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    public function favorites(Request $request)
    {
        $contacts = $this->buildContactListQuery($request)
            ->where('is_favorite', true)
            ->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }

    /**
     * Retrieve a contact.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function show(Request $request, string $contactId)
    {
        $contact = $this->getAccessibleContact($request, $contactId);

        return new ContactResource($contact);
    }

    /**
     * Mark favorite.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function favorite(Request $request, string $contactId)
    {
        $contact = $this->getAccessibleContact($request, $contactId);
        $contact->is_favorite = true;
        $contact->save();

        return new ContactResource($contact);
    }

    /**
     * Remove favorite.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function unfavorite(Request $request, string $contactId)
    {
        $contact = $this->getAccessibleContact($request, $contactId);
        $contact->is_favorite = false;
        $contact->save();

        return new ContactResource($contact);
    }

    /**
     * Toggle favorite status.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function toggleFavorite(Request $request, string $contactId)
    {
        $contact = $this->getAccessibleContact($request, $contactId);
        $contact->is_favorite = ! $contact->is_favorite;
        $contact->save();

        return new ContactResource($contact);
    }

    /**
     * Statistics for authenticated user contacts.
     */
    #[ResponseFromApiResource(ContactStatsResource::class, 'array')]
    public function stats(Request $request)
    {
        $vaultIds = $request->user()->vaults()->pluck('id');

        $stats = Contact::query()
            ->whereIn('vault_id', $vaultIds)
            ->selectRaw('COUNT(*) as total_contacts')
            ->selectRaw('SUM(CASE WHEN is_favorite THEN 1 ELSE 0 END) as favorite_contacts')
            ->selectRaw('SUM(CASE WHEN personal_note IS NOT NULL AND personal_note <> "" THEN 1 ELSE 0 END) as contacts_with_notes')
            ->firstOrFail();

        return new ContactStatsResource($stats->toArray());
    }

    /**
     * Update personal note.
     */
    #[BodyParam('personal_note', description: 'The personal note for the contact.', required: false)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function updateNote(Request $request, string $contactId)
    {
        $request->validate([
            'personal_note' => 'nullable|string|max:65535',
        ]);

        $contact = $this->getAccessibleContact($request, $contactId);
        $contact->personal_note = $request->input('personal_note');
        $contact->last_updated_at = now();
        $contact->save();

        return new ContactResource($contact);
    }

    private function getAccessibleContact(Request $request, string $contactId): Contact
    {
        $vaultIds = $request->user()->vaults()->pluck('id');

        return Contact::with(['gender', 'pronoun', 'vault'])
            ->where('id', $contactId)
            ->whereIn('vault_id', $vaultIds)
            ->firstOrFail();
    }
    private function buildContactListQuery(Request $request): Builder
    {
        $vaultIds = $request->user()->vaults()->pluck('id');

        $query = Contact::query()
            ->whereIn('vault_id', $vaultIds)
            ->where('listed', true)
            ->with(['gender', 'pronoun', 'vault']);

        if ($request->has('favorite')) {
            $favorite = $request->boolean('favorite');
            $query->where('is_favorite', $favorite);
        }

        if ($request->filled('search')) {
            $term = $request->input('search');
            $query->where(function (Builder $query) use ($term) {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('middle_name', 'like', "%{$term}%")
                    ->orWhere('nickname', 'like', "%{$term}%")
                    ->orWhere('maiden_name', 'like', "%{$term}%");
            });
        }

        $columnToOrder = preg_replace('/^%([a-z_]+)%.*$/', '$1', $request->user()->name_order);
        switch ($request->user()->contact_sort_order) {
            case $request->user()::CONTACT_SORT_ORDER_ASC:
                $query->orderBy($columnToOrder, 'asc');
                break;
            case $request->user()::CONTACT_SORT_ORDER_DESC:
                $query->orderBy($columnToOrder, 'desc');
                break;
            default:
                $query->orderBy('last_updated_at', 'desc');
                break;
        }

        return $query;
    }}
