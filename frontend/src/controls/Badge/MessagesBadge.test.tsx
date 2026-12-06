import React from "react";
import { render, screen } from "@testing-library/react";
import { describe, expect, it, vi } from "vitest";
import MessagesBadge from "./MessagesBadge";

const mocks = vi.hoisted(() => ({
  query: vi.fn(),
  totalItems: 3,
}));

vi.mock("@context/api/ApiProvider", () => ({
  useApi: () => ({
    useGetCollectionPaginated: (options: unknown) => {
      mocks.query(options);
      return { data: { items: [], totalItems: mocks.totalItems } };
    },
  }),
}));

describe("MessagesBadge", () => {
  it("counts every unread message visible in the beneficiary conversation", () => {
    render(<MessagesBadge utilisateurId="/utilisateurs/student" />);

    expect(mocks.query).toHaveBeenCalledWith(
      expect.objectContaining({
        path: "/messages",
        query: {
          "beneficiaire.uid": "student",
          "exists[demande]": false,
          nonLu: true,
          format_simple: true,
        },
        page: 1,
        itemsPerPage: 1,
        enabled: true,
      }),
    );
    expect(screen.getByText("3")).toBeInTheDocument();
  });

  it("keeps request conversations scoped to their request", () => {
    render(<MessagesBadge utilisateurId="student" demandeId="/demandes/42" />);

    expect(mocks.query).toHaveBeenCalledWith(
      expect.objectContaining({
        query: expect.objectContaining({
          "beneficiaire.uid": "student",
          "demande.id": 42,
          nonLu: true,
        }),
      }),
    );
  });
});
