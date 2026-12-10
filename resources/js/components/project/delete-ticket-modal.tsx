import { router } from "@inertiajs/react";
import { Button, Group, Modal, Stack, Text } from "@mantine/core";
import type { TicketRow } from "@/lib/project/ticket-types";
import * as ticketController from "@/wayfinder/App/Http/Controllers/TicketController";

type DeleteTicketModalProps = {
	projectId: number;
	ticketToDelete: TicketRow | null;
	opened: boolean;
	returnToIndex?: boolean;
	onClose: () => void;
	onExitTransitionEnd: () => void;
	onSuccess: () => void;
};

export default function DeleteTicketModal({
	projectId,
	ticketToDelete,
	opened,
	returnToIndex = false,
	onClose,
	onExitTransitionEnd,
	onSuccess,
}: DeleteTicketModalProps) {
	const deleteTicket = () => {
		if (ticketToDelete === null) {
			return;
		}

		router.delete(
			`${
				ticketController.destroy({
					project: projectId,
					ticket: ticketToDelete.id,
				}).url
			}${returnToIndex ? "?returnTo=index" : ""}`,
			{
				preserveScroll: true,
				onSuccess,
			},
		);
	};

	return (
		<Modal
			opened={opened}
			onClose={onClose}
			onExitTransitionEnd={onExitTransitionEnd}
			title="Delete ticket"
		>
			<Stack>
				<Text>Are you sure you want to delete “{ticketToDelete?.title}”?</Text>
				<Group justify="flex-end">
					<Button onClick={onClose} variant="default">
						Cancel
					</Button>
					<Button color="red" onClick={deleteTicket}>
						Delete ticket
					</Button>
				</Group>
			</Stack>
		</Modal>
	);
}
