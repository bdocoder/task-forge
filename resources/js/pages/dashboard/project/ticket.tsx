import { Head, Link, usePage } from "@inertiajs/react";
import {
	ActionIcon,
	Button,
	Group,
	Paper,
	Stack,
	Text,
	Title,
} from "@mantine/core";
import { ArrowLeftIcon } from "@phosphor-icons/react";
import { useState } from "react";
import DeleteTicketModal from "@/components/project/delete-ticket-modal";
import ProjectPage from "@/components/project/project-page";
import TicketDataList from "@/components/project/ticket-data-list";
import TicketDetailModal from "@/components/project/ticket-detail-modal";
import TicketStatusBadge from "@/components/project/ticket-status-badge";
import { toTicketMemberOptions } from "@/lib/project/ticket-members";
import { ticketTypeLabel } from "@/lib/project/ticket-options";
import type {
	ProjectMember,
	TicketRow,
	TicketValidation,
} from "@/lib/project/ticket-types";
import ticketRoutes from "@/wayfinder/routes/ticket";
import type { App } from "@/wayfinder/types";

export default function TicketShow() {
	const {
		props: { project, ticket, members, ticketValidation },
	} = usePage<{
		project: App.Models.Project;
		ticket: TicketRow;
		members: ProjectMember[];
		ticketValidation: TicketValidation;
	}>();
	const [editingTicket, setEditingTicket] = useState(false);
	const [editModalOpened, setEditModalOpened] = useState(false);
	const [deleteModalOpened, setDeleteModalOpened] = useState(false);
	const [ticketToDelete, setTicketToDelete] = useState<TicketRow | null>(null);

	const memberOptions = toTicketMemberOptions(members);
	const closeEditModal = () => {
		setEditModalOpened(false);
		setEditingTicket(false);
	};

	return (
		<>
			<Head title={ticket.title} />

			<ProjectPage project={project} activeTab="tickets">
				<Stack gap="md">
					<Group justify="space-between" align="flex-start">
						<Stack gap="xs">
							<Group gap="sm" wrap="nowrap">
								<ActionIcon
									component={Link}
									href={ticketRoutes.index(project.id).url}
									aria-label="Back to tickets"
									variant="default"
									size="lg"
								>
									<ArrowLeftIcon size={18} />
								</ActionIcon>
								<Title order={2}>{ticket.title}</Title>
							</Group>
							<Group gap="xs">
								<TicketStatusBadge status={ticket.status} />
								<Text c="dimmed">{ticketTypeLabel(ticket.type)}</Text>
							</Group>
						</Stack>
						<Group>
							<Button
								data-test="edit-ticket"
								onClick={() => {
									setEditingTicket(true);
									setEditModalOpened(true);
								}}
							>
								Edit ticket
							</Button>
							{ticket.canDelete && (
								<Button
									color="red"
									onClick={() => {
										setTicketToDelete(ticket);
										setDeleteModalOpened(true);
									}}
									variant="light"
								>
									Delete
								</Button>
							)}
						</Group>
					</Group>

					<Paper withBorder p="lg" radius="md">
						<TicketDataList ticket={ticket} />
					</Paper>
				</Stack>
			</ProjectPage>

			<TicketDetailModal
				projectId={project.id}
				memberOptions={memberOptions}
				ticketValidation={ticketValidation}
				opened={editModalOpened}
				selectedTicket={ticket}
				canDelete={ticket.canDelete}
				onClose={closeEditModal}
				editingTicket={editingTicket}
				setEditingTicket={(editing) => {
					setEditingTicket(editing);

					if (!editing) {
						setEditModalOpened(false);
					}
				}}
				onExitTransitionEnd={closeEditModal}
				onDelete={(selectedTicket) => {
					setTicketToDelete(selectedTicket);
					setDeleteModalOpened(true);
				}}
			/>

			<DeleteTicketModal
				projectId={project.id}
				ticketToDelete={ticketToDelete}
				opened={deleteModalOpened}
				returnToIndex
				onClose={() => setDeleteModalOpened(false)}
				onExitTransitionEnd={() => setTicketToDelete(null)}
				onSuccess={() => setDeleteModalOpened(false)}
			/>
		</>
	);
}
