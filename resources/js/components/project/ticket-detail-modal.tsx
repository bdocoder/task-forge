import { Form, Link } from "@inertiajs/react";
import {
	ActionIcon,
	Button,
	Group,
	Modal,
	Select,
	Stack,
	Text,
	Textarea,
	TextInput,
} from "@mantine/core";
import { ArrowSquareOutIcon } from "@phosphor-icons/react";
import type { TicketMemberOption } from "@/lib/project/ticket-members";
import {
	statusOptions,
	ticketTypeLabel,
	typeOptions,
} from "@/lib/project/ticket-options";
import type { TicketRow, TicketValidation } from "@/lib/project/ticket-types";
import * as ticketController from "@/wayfinder/App/Http/Controllers/TicketController";
import ticketRoutes from "@/wayfinder/routes/ticket";
import TicketDataList from "./ticket-data-list";
import TicketStatusBadge from "./ticket-status-badge";

type TicketDetailModalProps = {
	projectId: number;
	memberOptions: TicketMemberOption[];
	opened: boolean;
	selectedTicket: TicketRow | null;
	canDelete: boolean;
	editingTicket: boolean;
	setEditingTicket: (editing: boolean) => void;
	onClose: () => void;
	onExitTransitionEnd: () => void;
	onDelete: (ticket: TicketRow) => void;
	ticketValidation: TicketValidation;
};

export default function TicketDetailModal({
	projectId,
	memberOptions,
	opened,
	selectedTicket,
	canDelete,
	editingTicket,
	setEditingTicket,
	onClose,
	onExitTransitionEnd,
	onDelete,
	ticketValidation,
}: TicketDetailModalProps) {
	return (
		<Modal
			opened={opened}
			onClose={onClose}
			onExitTransitionEnd={onExitTransitionEnd}
			title={
				<Group gap="xs" wrap="nowrap">
					{editingTicket
						? "Edit ticket"
						: (selectedTicket?.title ?? "Ticket details")}
					{selectedTicket !== null && (
						<ActionIcon
							aria-label="Open ticket page"
							component={Link}
							data-test="open-ticket-page"
							href={
								ticketRoutes.show({
									project: projectId,
									ticket: selectedTicket.id,
								}).url
							}
							size="sm"
							variant="subtle"
						>
							<ArrowSquareOutIcon size={16} />
						</ActionIcon>
					)}
				</Group>
			}
			size="lg"
		>
			{selectedTicket !== null &&
				(editingTicket ? (
					<Form
						key={`${selectedTicket.id}-edit`}
						action={ticketController.update({
							project: projectId,
							ticket: selectedTicket.id,
						})}
						onSuccess={onClose}
					>
						{({ errors, processing }) => (
							<Stack>
								<TextInput
									autoFocus
									defaultValue={selectedTicket.title}
									error={errors.title}
									label="Title"
									name="title"
									data-test="ticket-title"
									required
									maxLength={ticketValidation.titleMaxLength}
								/>
								<Textarea
									defaultValue={selectedTicket.description ?? ""}
									error={errors.description}
									label="Description"
									name="description"
									rows={5}
									data-test="ticket-description"
									maxLength={ticketValidation.descriptionMaxLength}
								/>
								<Select
									data={typeOptions}
									defaultValue={selectedTicket.type}
									error={errors.type}
									label="Type"
									name="type"
									required
								/>
								<Select
									data={statusOptions}
									defaultValue={selectedTicket.status}
									error={errors.status}
									label="Status"
									name="status"
									required
								/>
								<Select
									clearable
									data={memberOptions}
									defaultValue={
										selectedTicket.assignee_id === null
											? null
											: String(selectedTicket.assignee_id)
									}
									error={errors.assignee_id}
									label="Assignee"
									name="assignee_id"
								/>
								<Group justify="flex-end">
									<Button
										onClick={() => setEditingTicket(false)}
										variant="default"
									>
										Cancel
									</Button>
									<Button
										data-test="save-ticket"
										loading={processing}
										type="submit"
									>
										Save changes
									</Button>
								</Group>
							</Stack>
						)}
					</Form>
				) : (
					<Stack>
						<Group>
							<TicketStatusBadge status={selectedTicket.status} />
							<Text c="dimmed">{ticketTypeLabel(selectedTicket.type)}</Text>
						</Group>
						<TicketDataList ticket={selectedTicket} />
						<Group justify="flex-end">
							{canDelete && (
								<Button
									color="red"
									onClick={() => onDelete(selectedTicket)}
									variant="subtle"
								>
									Delete
								</Button>
							)}
							<Button
								data-test="edit-ticket"
								onClick={() => setEditingTicket(true)}
							>
								Edit ticket
							</Button>
						</Group>
					</Stack>
				))}
		</Modal>
	);
}
