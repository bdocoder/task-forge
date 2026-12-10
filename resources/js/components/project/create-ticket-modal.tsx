import { Form } from "@inertiajs/react";
import {
	Button,
	Group,
	Modal,
	Select,
	Stack,
	Textarea,
	TextInput,
} from "@mantine/core";
import type { TicketMemberOption } from "@/lib/project/ticket-members";
import { typeOptions } from "@/lib/project/ticket-options";
import type { TicketValidation } from "@/lib/project/ticket-types";
import TicketType from "@/wayfinder/App/Enums/TicketType";
import * as ticketController from "@/wayfinder/App/Http/Controllers/TicketController";

type CreateTicketModalProps = {
	projectId: number;
	memberOptions: TicketMemberOption[];
	opened: boolean;
	onClose: () => void;
	ticketValidation: TicketValidation;
};

export default function CreateTicketModal({
	projectId,
	memberOptions,
	opened,
	onClose,
	ticketValidation,
}: CreateTicketModalProps) {
	return (
		<Modal opened={opened} onClose={onClose} title="New ticket">
			<Form
				action={ticketController.store(projectId)}
				method="post"
				onSuccess={onClose}
			>
				{({ errors, processing }) => (
					<Stack>
						<TextInput
							autoFocus
							error={errors.title}
							label="Title"
							name="title"
							data-test="ticket-title"
							required
							maxLength={ticketValidation.titleMaxLength}
						/>
						<Textarea
							error={errors.description}
							label="Description"
							name="description"
							rows={5}
							data-test="ticket-description"
							maxLength={ticketValidation.descriptionMaxLength}
						/>
						<Select
							data={typeOptions}
							defaultValue={TicketType.FEATURE}
							error={errors.type}
							label="Type"
							name="type"
							required
						/>
						<Select
							clearable
							data={memberOptions}
							error={errors.assignee_id}
							label="Assignee"
							name="assignee_id"
						/>
						<Group justify="flex-end">
							<Button onClick={onClose} variant="default">
								Cancel
							</Button>
							<Button
								data-test="create-ticket-submit"
								loading={processing}
								type="submit"
							>
								Create ticket
							</Button>
						</Group>
					</Stack>
				)}
			</Form>
		</Modal>
	);
}
