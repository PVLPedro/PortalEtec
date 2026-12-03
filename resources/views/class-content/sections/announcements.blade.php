@php
    $announcements = $classContent['announcements'];
    $canManage = $classContent['canManageAnnouncements'];

    $create = $canManage
        ? ['href' => route('class.announcements.create', $schoolClass), 'label' => 'Postar Comunicado', 'icon' => 'message-square-plus']
        : null;

    $search = $announcements->map(
        fn ($item) => implode(' ', [$item->title, $item->body, $item->author?->name]),
    );

    // ?comunicado=ID (vindo do dashboard): abre direto o comunicado, na página dele
    $openIndex = request()->filled('comunicado')
        ? $announcements->values()->search(fn ($item) => (int) $item->id === request()->integer('comunicado'))
        : false;
@endphp

<x-class-content.section
    id="announcementsSection"
    :items="$search"
    :open="$openIndex === false ? null : $openIndex"
>
    <x-class-content.toolbar
        title="Comunicados da Turma"
        icon="search"
        search-id="announcement-search"
        placeholder="Pesquisar Comunicados (Título, Mensagem ou Autor)"
        :create="$create"
    />

    <x-class-content.pagination label="Comunicados" empty-text="Nenhum comunicado" />

    <x-class-content.list
        columns="grid-cols-[auto_1fr_auto_auto_auto]"
        :headers="['', 'Comunicado', 'Data de Postagem', '', '']"
        empty="Nenhum Comunicado publicado ainda."
        no-results="Nenhum comunicado encontrado com os termos pesquisados."
        :create="$create"
    >
        @foreach ($announcements as $announcement)
            <x-class-content.list-row :index="$loop->index">
                <x-class-content.icon-box :icon="$schoolClass->icon->code" />

                <x-class-content.cell>
                    {{ $announcement->title }}
                    <x-slot name="secondary">
                        <x-class-content.person :user="$announcement->author" />
                    </x-slot>
                </x-class-content.cell>

                <x-class-content.cell>
                    {{ $announcement->created_at->format('d/m/Y') }}
                    <x-slot name="secondary">{{ $announcement->created_at->format('H\hi') }}</x-slot>
                </x-class-content.cell>

                <x-slot name="actions">
                    <x-class-content.row-actions
                        :can="$canManage"
                        :edit="route('class.announcements.edit', [$schoolClass, $announcement])"
                        :destroy="route('class.announcements.destroy', [$schoolClass, $announcement])"
                        :name="'o comunicado ' . $announcement->title"
                        label="Excluir comunicado"
                    />
                </x-slot>

                <x-slot name="expansion">
                    <p class="whitespace-pre-line text-text">{{ $announcement->body }}</p>
                </x-slot>
            </x-class-content.list-row>
        @endforeach
    </x-class-content.list>
</x-class-content.section>
