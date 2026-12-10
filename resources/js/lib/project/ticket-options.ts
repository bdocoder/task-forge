import TicketStatus from "@/wayfinder/App/Enums/TicketStatus";
import TicketType from "@/wayfinder/App/Enums/TicketType";
import type { TicketRow } from "./ticket-types";

export const statusOptions = [
	{ value: TicketStatus.NOT_STARTED, label: "Not started" },
	{ value: TicketStatus.IN_PROGRESS, label: "In progress" },
	{ value: TicketStatus.COMPLETED, label: "Completed" },
] satisfies { value: TicketRow["status"]; label: string }[];

export function ticketStatusLabel(status: TicketRow["status"]): string {
	const option = statusOptions.find(({ value }) => value === status);

	if (option === undefined) {
		throw new Error(`Missing label for ticket status "${status}".`);
	}

	return option.label;
}

export const typeOptions = [
	{ value: TicketType.FEATURE, label: "Feature" },
	{ value: TicketType.BUG, label: "Bug" },
	{ value: TicketType.REFACTOR, label: "Refactor" },
] satisfies { value: TicketRow["type"]; label: string }[];

export function ticketTypeLabel(type: TicketRow["type"]): string {
	const option = typeOptions.find(({ value }) => value === type);

	if (option === undefined) {
		throw new Error(`Missing label for ticket type "${type}".`);
	}

	return option.label;
}
