package com.cashflow.circle.data.local

import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.RoomDatabase
import androidx.room.Upsert
import kotlinx.coroutines.flow.Flow

@Entity(tableName = "cached_items")
data class CachedItem(
    @PrimaryKey val key: String,
    val value: String
)

@Dao
interface CachedItemDao {
    @Query("SELECT value FROM cached_items WHERE `key` = :key")
    suspend fun get(key: String): String?

    @Query("SELECT value FROM cached_items WHERE `key` = :key")
    fun observe(key: String): Flow<String?>

    @Upsert
    suspend fun upsert(item: CachedItem)

    @Query("DELETE FROM cached_items")
    suspend fun clear()
}

@Database(entities = [CachedItem::class], version = 1, exportSchema = false)
abstract class AppDatabase : RoomDatabase() {
    abstract fun cachedItemDao(): CachedItemDao
}
