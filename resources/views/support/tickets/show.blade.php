@extends('layouts.index')

@section('tickets-active', 'active')

@section('main')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">
                <i class='bx bx-support me-2'></i>Détails du ticket
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="{{ route('support.tickets.index') }}">Mes tickets</a>
                    </li>
                    <li class="breadcrumb-item active">Détails</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('support.tickets.index') }}" class="btn btn-secondary">
            <i class='bx bx-arrow-back me-1'></i>Retour
        </a>
    </div>

    @if($ticket->is_breached)
        <div class="alert alert-danger d-flex align-items-center" role="alert">
            <i class='bx bx-error-circle me-2 fs-4'></i>
            <div>
                <strong>SLA breached</strong> — due {{ $ticket->due_date?->format('d/m/Y H:i') }}.
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ $ticket->title }}</h5>
                    <span class="badge {{ $ticket->status === 'open' ? 'bg-success' : 'bg-secondary' }}">
                        {{ $ticket->status === 'open' ? 'Ouvert' : 'Résolu' }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6 class="fw-bold">Description</h6>
                        <p class="text-muted">{{ $ticket->description }}</p>
                    </div>

                    <div class="mt-4">
                        <h6 class="fw-bold mb-3">Conversation</h6>
                        <div class="chat-messages p-4">
                            <div class="chat-message-left pb-4">
                                <div>
                                    <div class="text-muted d-flex justify-content-start align-items-center mb-1">
                                        <strong class="me-2">{{ $ticket->user->name }}</strong>
                                        <span class="badge bg-secondary">Client</span>
                                        <small class="ms-2">{{ $ticket->created_at->format('d/m/Y H:i') }}</small>
                                    </div>
                                    <div class="flex-shrink-1 bg-light rounded py-2 px-3 ml-3">
                                        {{ $ticket->description }}
                                    </div>
                                </div>
                            </div>

                            @foreach($ticket->replies as $reply)
                                @php $isSupport = $reply->user->role?->name === 'Support'; @endphp
                                <div class="chat-message-{{ $isSupport ? 'right' : 'left' }} pb-4">
                                    <div>
                                        <div class="text-muted d-flex justify-content-{{ $isSupport ? 'end' : 'start' }} align-items-center mb-1 flex-wrap gap-1">
                                            <strong class="me-2">{{ $reply->user->name }}</strong>
                                            <span class="badge {{ $isSupport ? 'bg-primary' : 'bg-secondary' }}">
                                                {{ $reply->user->role?->name ?? 'User' }}
                                            </span>
                                            @if($reply->is_internal)
                                                <span class="badge bg-warning text-dark">Internal note</span>
                                            @endif
                                            <small class="ms-2">{{ $reply->created_at->format('d/m/Y H:i') }}</small>
                                        </div>
                                        <div class="flex-shrink-1 {{ $reply->is_internal ? 'bg-warning-subtle border border-warning' : ($isSupport ? 'bg-primary text-white' : 'bg-light') }} rounded py-2 px-3">
                                            {{ $reply->message }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($ticket->status === 'open')
                            <div class="mt-4">
                                <form action="{{ route('support.tickets.reply', $ticket->id) }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="message" class="form-label">Votre réponse</label>
                                        <textarea class="form-control @error('message') is-invalid @enderror"
                                                id="message"
                                                name="message"
                                                rows="3"
                                                required></textarea>
                                        @error('message')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" value="1" id="is_internal" name="is_internal">
                                        <label class="form-check-label" for="is_internal">
                                            Internal note (hidden from customer)
                                        </label>
                                    </div>
                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary">
                                            <i class='bx bx-send me-1'></i>Envoyer
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Informations</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class='bx bx-user me-2'></i>Client</span>
                            <span class="text-muted">{{ $ticket->user->name }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class='bx bx-category me-2'></i>Catégorie</span>
                            <span class="text-muted">{{ $ticket->category?->name ?? '—' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class='bx bx-flag me-2'></i>Priorité</span>
                            <span class="badge {{ $ticket->priorityBadgeClass() }}">{{ $ticket->priorityLabel() }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class='bx bx-time-five me-2'></i>Échéance SLA</span>
                            <span class="{{ $ticket->is_breached ? 'text-danger fw-bold' : 'text-muted' }}">
                                {{ $ticket->due_date?->format('d/m/Y H:i') ?? '—' }}
                                @if($ticket->is_breached)
                                    <span class="badge bg-danger">BREACHED</span>
                                @endif
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class='bx bx-calendar me-2'></i>Créé le</span>
                            <span class="text-muted">{{ $ticket->created_at->format('d/m/Y H:i') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class='bx bx-refresh me-2'></i>Dernière mise à jour</span>
                            <span class="text-muted">{{ $ticket->updated_at->format('d/m/Y H:i') }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            @if($ticket->status === 'open')
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('support.tickets.resolve', $ticket->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="btn btn-success w-100"
                                    onclick="return confirm('Êtes-vous sûr de vouloir marquer ce ticket comme résolu ?')">
                                <i class='bx bx-check-circle me-1'></i>Marquer comme résolu
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('styles')
<style>
    .chat-messages { max-height: 500px; overflow-y: auto; }
    .chat-message-left { margin-right: 20%; }
    .chat-message-right { margin-left: 20%; }
</style>
@endsection
