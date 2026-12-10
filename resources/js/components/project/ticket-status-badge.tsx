import { Badge, type BadgeProps } from "@mantine/core";
import { ticketStatusLabel } from "@/lib/project/ticket-options";
import type { TicketRow } from "@/lib/project/ticket-types";

type TicketStatusBadgeProps = Omit<BadgeProps, "children"> & {
	status: TicketRow["status"];
};

export default function TicketStatusBadge({
	status,
	...badgeProps
}: TicketStatusBadgeProps) {
	return <Badge {...badgeProps}>{ticketStatusLabel(status)}</Badge>;
}
