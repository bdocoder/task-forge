import type { App } from "@/wayfinder/types";

type Ticket = App.Models.Ticket;
type User = App.Models.User;

export type ProjectMember = Pick<User, "id" | "name">;
export type TicketRow = Pick<
	Ticket,
	| "id"
	| "title"
	| "description"
	| "type"
	| "status"
	| "author_id"
	| "assignee_id"
	| "created_at"
	| "updated_at"
	| "resolved_at"
> & {
	author: ProjectMember | null;
	assignee: ProjectMember | null;
	canDelete: boolean;
};

export type TicketFilterValues = {
	search: string;
	status: Ticket["status"] | "";
	type: Ticket["type"] | "";
	assignee_id: string;
	per_page: number;
};

export type PaginatedTickets = {
	data: TicketRow[];
	current_page: number;
	last_page: number;
	per_page: number;
	total: number;
};

export type TicketValidation = {
	titleMaxLength: number;
	descriptionMaxLength: number;
};
