import type { ProjectMember } from "./ticket-types";

export type TicketMemberOption = { value: string; label: string };

export function toTicketMemberOptions(
	members: readonly ProjectMember[],
): TicketMemberOption[] {
	return members.map((member) => ({
		value: String(member.id),
		label: member.name,
	}));
}
