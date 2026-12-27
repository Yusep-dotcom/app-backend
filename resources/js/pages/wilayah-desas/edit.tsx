import { FormEvent } from "react";
import { Head, Link, useForm } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface Props {
    wilayah_desa: {
        id: number;
        kode_desa: string;
        nama_desa: string;
        kecamatan: string;
    };
}

export default function WilayahDesaEdit({ wilayah_desa }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        kode_desa: wilayah_desa.kode_desa,
        nama_desa: wilayah_desa.nama_desa,
        kecamatan: wilayah_desa.kecamatan,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(`/wilayah-desas/${wilayah_desa.id}`);
    };

    return (
        <>
            <Head title="Edit Wilayah Desa" />
            <div className="p-4">
                <Card className="max-w-lg">
                    <CardHeader>
                        <CardTitle>Edit Wilayah Desa</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="space-y-2">
                                <Label>Kode Desa</Label>
                                <Input
                                    value={data.kode_desa}
                                    onChange={(e) =>
                                        setData("kode_desa", e.target.value)
                                    }
                                />
                                {errors.kode_desa && (
                                    <p className="text-sm text-red-600">
                                        {errors.kode_desa}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Nama Desa</Label>
                                <Input
                                    value={data.nama_desa}
                                    onChange={(e) =>
                                        setData("nama_desa", e.target.value)
                                    }
                                />
                                {errors.nama_desa && (
                                    <p className="text-sm text-red-600">
                                        {errors.nama_desa}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-2">
                                <Label>Kecamatan</Label>
                                <Input
                                    value={data.kecamatan}
                                    onChange={(e) =>
                                        setData("kecamatan", e.target.value)
                                    }
                                />
                                {errors.kecamatan && (
                                    <p className="text-sm text-red-600">
                                        {errors.kecamatan}
                                    </p>
                                )}
                            </div>

                            <div className="flex gap-2">
                                <Button asChild type="button" variant="outline">
                                    <Link href="/wilayah-desas">Kembali</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    Simpan
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

WilayahDesaEdit.layout = {
    breadcrumbs: [
        { title: "Data Wilayah Desa", href: "/wilayah-desas" },
        { title: "Edit Wilayah Desa", href: "/wilayah-desas/edit" },
    ],
};
