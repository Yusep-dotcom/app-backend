import { router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";

interface Props {
    wilayahDesaId: number;
}

export default function DeleteWilayahDesaButton({ wilayahDesaId }: Props) {
    const handleDelete = () => {
        if (window.confirm("Yakin ingin menghapus data wilayah desa ini?")) {
            router.delete(`/wilayah-desas/${wilayahDesaId}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <Button variant="destructive" size="sm" onClick={handleDelete}>
            Hapus
        </Button>
    );
}
