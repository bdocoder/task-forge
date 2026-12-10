import { usePage } from "@inertiajs/react";
import { useEffect, useState } from "react";
import CreateTicketModal from "@/components/project/create-ticket-modal";
import DeleteTicketModal from "@/components/project/delete-ticket-modal";
import ProjectPage from "@/components/project/project-page";
import TicketDetailModal from "@/components/project/ticket-detail-modal";
import TicketFilters from "@/components/project/ticket-filters";
import { toTicketMemberOptions } from "@/lib/project/ticket-members";
import type {
	PaginatedTickets,
	ProjectMember,
	TicketFilterValues,
	TicketRow,
	TicketValidation,
} from "@/lib/project/ticket-types";
import type { App } from "@/wayfinder/types";

export default function ProjectTickets() {
	const {
		props: {
			project,
			tickets,
			members,
			filters,
			openTicketId,
			perPageOptions,
			ticketValidation,
		},
	} = usePage<{
		project: App.Models.Project;
		tickets: PaginatedTickets;
		members: ProjectMember[];
		filters: TicketFilterValues;
		openTicketId: number | null;
		perPageOptions: number[];
		ticketValidation: TicketValidation;
	}>();
	const [createModalOpened, setCreateModalOpened] = useState(false);
	const [ticketModalOpened, setTicketModalOpened] = useState(false);
	const [selectedTicket, setSelectedTicket] = useState<TicketRow | null>(null);
	const [editingTicket, setEditingTicket] = useState(false);
	const [deleteModalOpened, setDeleteModalOpened] = useState(false);
	const [ticketToDelete, setTicketToDelete] = useState<TicketRow | null>(null);
	const [dismissedOpenTicketId, setDismissedOpenTicketId] = useState<
		number | null
	>(null);

	useEffect(() => {
		if (openTicketId === null || openTicketId === dismissedOpenTicketId) {
			return;
		}

		const ticket = tickets.data.find(({ id }) => id === openTicketId);

		if (ticket !== undefined) {
			setSelectedTicket(ticket);
			setEditingTicket(false);
			setTicketModalOpened(true);
		}
	}, [dismissedOpenTicketId, openTicketId, tickets.data]);

	const memberOptions = toTicketMemberOptions(members);

	const openTicket = (ticket: TicketRow) => {
		setSelectedTicket(ticket);
		setEditingTicket(false);
		setTicketModalOpened(true);
	};

	const closeTicket = () => {
		setTicketModalOpened(false);

		if (openTicketId !== null) {
			setDismissedOpenTicketId(openTicketId);

			const url = new URL(window.location.href);
			url.searchParams.delete("openTicket");
			window.history.replaceState(window.history.state, "", url);
		}
	};

	const canDeleteSelectedTicket = selectedTicket?.canDelete ?? false;

	return (
		<ProjectPage project={project} activeTab="tickets">
			<TicketFilters
				projectId={project.id}
				tickets={tickets}
				filters={filters}
				memberOptions={memberOptions}
				perPageOptions={perPageOptions}
				openTicket={openTicket}
				onCreateTicket={() => setCreateModalOpened(true)}
			/>

			<CreateTicketModal
				projectId={project.id}
				memberOptions={memberOptions}
				ticketValidation={ticketValidation}
				opened={createModalOpened}
				onClose={() => setCreateModalOpened(false)}
			/>

			<TicketDetailModal
				projectId={project.id}
				memberOptions={memberOptions}
				ticketValidation={ticketValidation}
				opened={ticketModalOpened}
				selectedTicket={selectedTicket}
				canDelete={canDeleteSelectedTicket}
				onClose={closeTicket}
				editingTicket={editingTicket}
				setEditingTicket={setEditingTicket}
				onExitTransitionEnd={() => {
					setSelectedTicket(null);
					setEditingTicket(false);
				}}
				onDelete={(ticket) => {
					setTicketToDelete(ticket);
					setDeleteModalOpened(true);
				}}
			/>

			<DeleteTicketModal
				projectId={project.id}
				ticketToDelete={ticketToDelete}
				opened={deleteModalOpened}
				onClose={() => setDeleteModalOpened(false)}
				onExitTransitionEnd={() => setTicketToDelete(null)}
				onSuccess={() => {
					setDeleteModalOpened(false);
					closeTicket();
				}}
			/>
		</ProjectPage>
	);
}
